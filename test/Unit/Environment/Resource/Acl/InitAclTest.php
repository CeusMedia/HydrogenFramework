<?php

declare(strict_types=1);

namespace CeusMedia\HydrogenFrameworkUnitTest\Environment\Resource\Acl;

use CeusMedia\HydrogenFramework\Environment\Resource\Acl\Abstraction as AbstractAcl;
use CeusMedia\HydrogenFramework\Environment\Resource\Acl\AllPublic;
use CeusMedia\HydrogenFramework\Environment\Resource\Module\Definition\Hook as HookDefinition;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use CeusMedia\HydrogenFramework\Hook;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;
use stdClass;

/**
 *	Access must be denied if access control is wanted, but could not be set up.
 *	@covers		\CeusMedia\HydrogenFramework\Environment::initAcl
 */
class InitAclTest extends TestCase
{
	protected WebEnvironment $env;

	public function testInitAcl_withoutHook_isPublic(): void
	{
		$this->initAcl();
		self::assertInstanceOf( AllPublic::class, $this->env->getAcl() );
		self::assertTrue( $this->env->getAcl()->has( 'admin', 'delete' ) );
	}

	/**
	 *	@dataProvider	provideValidHooks
	 */
	public function testInitAcl_withValidHook_usesProvidedClass( array $methods ): void
	{
		$this->initAcl( $methods );
		self::assertInstanceOf( InitAclTestAcl::class, $this->env->getAcl() );
		self::assertFalse( $this->env->getAcl()->has( 'admin', 'delete' ) );
	}

	/**
	 *	@dataProvider	provideInvalidHooks
	 */
	public function testInitAcl_withInvalidHook_willThrowException( string $method ): void
	{
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessageMatches( '/ACL class/' );
		$this->initAcl( [$method] );
	}

	public static function provideValidHooks(): array
	{
		return [
			'single'					=> [['provideAcl']],
			'other hook declines after'	=> [['provideAcl', 'decline']],
			'other hook declines before'=> [['decline', 'provideAcl']],
			'other hook fails after'	=> [['provideAcl', 'fail']],
			'other hook fails before'	=> [['fail', 'provideAcl']],
		];
	}

	public static function provideInvalidHooks(): array
	{
		return [
			'hook fails'				=> ['fail'],
			'hook declines'				=> ['decline'],
			'hook method missing'		=> ['notExisting'],
			'class missing'				=> ['provideMissingClass'],
			'class is not an ACL'		=> ['provideWrongClass'],
		];
	}

	protected function initAcl( array $hookMethods = [] ): void
	{
		foreach( $hookMethods as $method )
			$this->env->getCaptain()->registerCustomHook(
				new HookDefinition( InitAclTestHook::class.'::'.$method, 'Env', 'initAcl' )
			);
		( new ReflectionMethod( $this->env, 'initAcl' ) )->invoke( $this->env );
	}

	protected function setUp(): void
	{
		$pathApp	= dirname( __DIR__, 4 ).'/assets/app/';
		if( !file_exists( $pathApp.'logs' ) )
			mkdir( $pathApp.'logs' );
		$this->env	= new WebEnvironment( ['pathApp' => '', 'uri' => $pathApp, 'isTest' => TRUE] );
	}
}

class InitAclTestHook extends Hook
{
	public function provideAcl(): bool
	{
		$this->payload['className']	= InitAclTestAcl::class;
		return TRUE;
	}

	public function provideMissingClass(): bool
	{
		$this->payload['className']	= 'Not_Existing_Acl';
		return TRUE;
	}

	public function provideWrongClass(): bool
	{
		$this->payload['className']	= stdClass::class;
		return TRUE;
	}

	public function decline(): bool
	{
		return FALSE;
	}

	public function fail(): bool
	{
		throw new RuntimeException( 'Backend not available' );
	}
}

class InitAclTestAcl extends AbstractAcl
{
	public function index( ?string $controller = NULL, int|string|NULL $roleId = NULL ): array
	{
		return [];
	}

	public function setRight( int|string $roleId, string $controller, string $action ): int
	{
		return 0;
	}

	protected function getRights( int|string $roleId ): array
	{
		return [];
	}

	protected function getRole( int|string $roleId ): object|array
	{
		return [];
	}
}
