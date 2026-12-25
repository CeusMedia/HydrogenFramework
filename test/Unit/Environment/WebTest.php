<?php

declare(strict_types=1);

namespace CeusMedia\HydrogenFrameworkUnitTest\Environment;

use CeusMedia\HydrogenFramework\Environment\Web;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;

/**
 *	@coversDefaultClass	\CeusMedia\HydrogenFramework\Environment\Web
 */
class WebTest extends TestCase
{
	/**
	 *	@covers			::getCookie
	 */
	public function testGetCookie_notInitialized_throwsException(): void
	{
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'Cookie resource not initialized within environment' );
		( new ReflectionClass( Web::class ) )->newInstanceWithoutConstructor()->getCookie();
	}

	/**
	 *	Hooks called during construction can ask for request before it has been initialized.
	 *	@covers			::getRequest
	 */
	public function testGetRequest_notInitialized_returnsEmptyRequest(): void
	{
		$env	= ( new ReflectionClass( Web::class ) )->newInstanceWithoutConstructor();
		self::assertSame( [], $env->getRequest()->getAll() );
	}

	/**
	 *	@covers			::isHostInList
	 *	@dataProvider	provideHosts
	 */
	public function testIsHostInList( bool $expected, string $host, array $list ): void
	{
		$method	= new ReflectionMethod( Web::class, 'isHostInList' );
		self::assertSame( $expected, $method->invoke( NULL, $host, $list ) );
	}

	public static function provideHosts(): array
	{
		$own	= ['example.org'];
		$sub	= ['*.example.org'];
		return [
			'same'					=> [TRUE, 'example.org', $own],
			'with port'				=> [TRUE, 'example.org:8443', $own],
			'other case'			=> [TRUE, 'Example.ORG', [' EXAMPLE.org ']],
			'second item'			=> [TRUE, 'example.com', ['example.org', ' example.com']],
			'IPv4'					=> [TRUE, '127.0.0.1:80', ['127.0.0.1']],
			'IPv6'					=> [TRUE, '[::1]:80', ['[::1]']],
			'wildcard'				=> [TRUE, 'www.example.org', $sub],
			'wildcard, deep'		=> [TRUE, 'a.b.example.org', $sub],
			'other'					=> [FALSE, 'evil.example', $own],
			'subdomain'				=> [FALSE, 'www.example.org', $own],
			'as suffix'				=> [FALSE, 'notexample.org', $own],
			'as prefix'				=> [FALSE, 'example.org.evil.example', $own],
			'wildcard, domain'		=> [FALSE, 'example.org', $sub],
			'wildcard, as suffix'	=> [FALSE, 'notexample.org', $sub],
			'wildcard, no name'		=> [FALSE, '.example.org', $sub],
			'wildcard, only'		=> [FALSE, 'evil.example', ['*', '*.']],
			'credentials'			=> [FALSE, 'example.org:80@evil.example', $own],
			'port, not numeric'		=> [FALSE, 'example.org:evil', $own],
			'path'					=> [FALSE, 'evil.example/.example.org', $sub],
			'path traversal'		=> [FALSE, '../.example.org', $sub],
			'line break'			=> [FALSE, "example.org\n", $own],
			'empty item'			=> [FALSE, '', ['']],
		];
	}
}
