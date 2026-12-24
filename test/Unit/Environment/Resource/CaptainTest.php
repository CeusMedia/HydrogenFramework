<?php

declare(strict_types=1);

namespace CeusMedia\HydrogenFrameworkUnitTest\Environment\Resource;

use CeusMedia\HydrogenFramework\Environment\Resource\Captain;
use CeusMedia\HydrogenFramework\Environment\Resource\Messenger;
use CeusMedia\HydrogenFramework\Environment\Resource\Module\Definition as ModuleDefinition;
use CeusMedia\HydrogenFramework\Environment\Resource\Module\Definition\Hook as HookDefinition;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use CeusMedia\HydrogenFramework\Hook;
use CeusMedia\HydrogenFramework\View\Helper\ExceptionPage;
use CeusMedia\HydrogenFrameworkUnitTest\Environment\TestCase;
use RuntimeException;

/**
 *	@coversDefaultClass	\CeusMedia\HydrogenFramework\Environment\Resource\Captain
 */
class CaptainTest extends TestCase
{
	protected Captain $captain;

	public function testCallHook_registeredAfterFirstCall_willBeCalled(): void
	{
		//  any other hook is needed to have events processed at all
		$this->captain->registerCustomHook( new HookDefinition( CaptainTestHook::class.'::returnTrue', 'Test', 'otherEvent' ) );
		self::assertNotTrue( $this->callHook() );
		$this->register( 'returnTrue' );
		self::assertTrue( $this->callHook() );
		self::assertSame( ['returnTrue'], CaptainTestHook::$calls );
	}

	public function testCallHook_repeatedly(): void
	{
		$this->register( 'returnTrue' );
		self::assertTrue( $this->callHook() );
		self::assertTrue( $this->callHook() );
		self::assertCount( 2, CaptainTestHook::$calls );
	}

	/**
	 *	@dataProvider	provideOrdersOnSameLevel
	 */
	public function testCallHook_sameLevel_resultIsNotRevokedByOtherHook( array $methods ): void
	{
		foreach( $methods as $method )
			$this->register( $method );
		self::assertTrue( $this->callHook() );
		self::assertSame( $methods, CaptainTestHook::$calls );
	}

	public function testCallHook_handledLevel_breaksChain(): void
	{
		$this->register( 'returnFalse', Captain::LEVEL_LOW );
		$this->register( 'returnTrue', Captain::LEVEL_HIGH );
		self::assertTrue( $this->callHook() );
		self::assertSame( ['returnTrue'], CaptainTestHook::$calls );
	}

	public function testCallHook_unhandled_callsAllLevels(): void
	{
		$this->register( 'returnFalse', Captain::LEVEL_HIGH );
		$this->register( 'returnNull', Captain::LEVEL_LOW );
		self::assertFalse( $this->callHook() );
		self::assertSame( ['returnFalse', 'returnNull'], CaptainTestHook::$calls );
	}

	public function testCallHook_recursion_isAvoided(): void
	{
		$this->register( 'callSameEvent' );
		self::assertTrue( $this->callHook() );
		self::assertSame( ['callSameEvent'], CaptainTestHook::$calls );
	}

	/**
	 *	Failing hooks are reported by exception, if environment has no messenger.
	 *	@dataProvider	provideFailingMethods
	 */
	public function testCallHook_failing_keepsOutputBuffers( string $method ): void
	{
		$this->register( $method );
		ob_start();
		print( 'outer' );
		$level	= ob_get_level();
		try{
			$this->callHook();
			$exception	= NULL;
		}
		catch( RuntimeException $e ){
			$exception	= $e;
		}
		$levelAfter	= ob_get_level();
		$content	= $levelAfter > 0 ? ob_get_clean() : '';
		self::assertNotNull( $exception );
		self::assertSame( $level, $levelAfter );
		self::assertSame( 'outer', $content );
	}

	/**
	 *	@dataProvider	provideFailingMethods
	 */
	public function testCallHook_failing_reportsModuleOfFailingHook( string $method ): void
	{
		$this->addModule( 'Module_First', 'returnFalse' );
		$this->addModule( 'Module_Second', $method );
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'Fetching resource event hook Module_Second>>Test>>event failed: ' );
		$this->callHook();
	}

	/**
	 *	@dataProvider	provideFailingMethods
	 */
	public function testCallHook_failing_notesEscapedMessage( string $method, string $error ): void
	{
		$messenger	= $this->useWebEnvironmentWithMessenger();
		$this->addModule( 'Module_First', 'returnFalse' );
		$this->addModule( 'Module_Second', $method );
		self::assertFalse( $this->callHook() );

		$messages	= array_column( $messenger->getMessages(), 'message' );
		$messenger->clear();
		self::assertSame( [
			'Fetching resource event hook Module_Second&gt;&gt;Test&gt;&gt;event failed: '.$error,
			'Call on event event@Test hooked by module Module_Second failed: '.$error,
		], $messages );
	}

	/**
	 *	@dataProvider	provideFailingMethods
	 */
	public function testCallHook_failing_hidesMessageInLiveMode( string $method ): void
	{
		$messenger	= $this->useWebEnvironmentWithMessenger();
		$this->addModule( 'Module_First', $method );
		$this->env->setMode( WebEnvironment::MODE_LIVE );
		$logBefore	= (string) ini_set( 'error_log', '/dev/null' );
		self::assertFalse( $this->callHook() );
		ini_set( 'error_log', $logBefore );

		$messages	= array_column( $messenger->getMessages(), 'message' );
		$messenger->clear();
		self::assertSame( [ExceptionPage::$neutralMessage], array_values( array_unique( $messages ) ) );
	}

	public function testCallHook_printing_notesEscapedOutput(): void
	{
		$messenger	= $this->useWebEnvironmentWithMessenger();
		$this->addModule( 'Module_First', 'printHtml' );
		self::assertFalse( $this->callHook() );

		$messages	= array_column( $messenger->getMessages(), 'message' );
		$messenger->clear();
		self::assertSame( [
			'Call on event event@Test hooked by module Module_First reported: <pre>&lt;/xmp&gt;&lt;/pre&gt;&lt;b&gt;50%s&lt;/b&gt;</pre>',
		], $messages );
	}

	public static function provideFailingMethods(): array
	{
		return [
			'method is missing'			=> ['notExisting', 'Hook handling function '.CaptainTestHook::class.'::notExisting is not existing'],
			'method throws exception'	=> ['fail', 'Test &lt;b&gt;'],
		];
	}

	public static function provideOrdersOnSameLevel(): array
	{
		return [
			[['returnTrue', 'returnFalse']],
			[['returnFalse', 'returnTrue']],
			[['returnTrue', 'returnNull']],
		];
	}

	protected function callHook(): ?bool
	{
		$payload	= [];
		return $this->captain->callHook( 'Test', 'event', $this, $payload );
	}

	protected function addModule( string $moduleId, string $method ): void
	{
		$module	= new ModuleDefinition( $moduleId, '1.0', '' );
		$module->isActive	= TRUE;
		$module->addHook( new HookDefinition( CaptainTestHook::class.'::'.$method, 'Test', 'event' ) );
		$this->env->getModules()->add( $module );
	}

	protected function useWebEnvironmentWithMessenger(): Messenger
	{
		$this->env	= new WebEnvironment( [
			'pathApp'	=> '',
			'uri'		=> $this->baseTestPath.'assets/app/',
			'isTest'	=> TRUE,
		] );
		$this->env->setMode( WebEnvironment::MODE_TEST );
		$this->captain	= $this->env->getCaptain();
		$this->captain->setLogCalls( FALSE );
		$messenger	= $this->env->getMessenger();
		self::assertNotNull( $messenger );
		$messenger->enable( TRUE );													//  disabled by default, if response is not HTML
		$messenger->clear();
		return $messenger;
	}

	protected function register( string $method, int $level = Captain::LEVEL_MID ): void
	{
		$this->captain->registerCustomHook( new HookDefinition( CaptainTestHook::class.'::'.$method, 'Test', 'event', $level ) );
	}

	protected function setUp(): void
	{
		parent::setUp();
		$this->captain	= $this->env->getCaptain();
		$this->captain->setLogCalls( FALSE );
		CaptainTestHook::$calls	= [];
	}
}

class CaptainTestHook extends Hook
{
	public static array $calls	= [];

	public function returnTrue(): bool
	{
		self::$calls[]	= __FUNCTION__;
		return TRUE;
	}

	public function returnFalse(): bool
	{
		self::$calls[]	= __FUNCTION__;
		return FALSE;
	}

	public function returnNull(): ?bool
	{
		self::$calls[]	= __FUNCTION__;
		return NULL;
	}

	public function fail(): bool
	{
		print( 'inner' );
		throw new RuntimeException( 'Test <b>' );
	}

	public function printHtml(): bool
	{
		print( '</xmp></pre><b>50%s</b>' );
		return FALSE;
	}

	public function callSameEvent(): bool
	{
		self::$calls[]	= __FUNCTION__;
		$payload	= [];
		$this->env->getCaptain()->callHook( 'Test', 'event', $this, $payload );
		return TRUE;
	}
}
