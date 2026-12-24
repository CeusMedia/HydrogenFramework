<?php

declare(strict_types=1);

namespace CeusMedia\HydrogenFrameworkUnitTest\Application\Web;

use CeusMedia\HydrogenFramework\Environment;
use PHPUnit\Framework\TestCase;

/**
 *	@coversDefaultClass	\CeusMedia\HydrogenFramework\Application\Web\Site
 */
class SiteTest extends TestCase
{
	protected const string SCRIPT	= '<img src=x onerror=alert(1)>';

	public function testRun_invalidAction_escapesActionInErrorPage(): void
	{
		$output	= $this->runSite( Environment::MODE_LIVE, [
			'__controller'	=> 'index',
			'__action'		=> self::SCRIPT,
			'__contentOnly'	=> '1',
		] );
		self::assertStringContainsString( 'Not Found', $output );
		self::assertStringContainsString( '&lt;img src=x', $output );
		self::assertStringNotContainsString( '<img', $output );
	}

	public function testRun_exception_escapesMessageInBodyAndMessenger(): void
	{
		$output	= $this->runSite( Environment::MODE_TEST, $this->getFailingRequest() );
		self::assertStringContainsString( 'Error: Failed: &lt;img src=x', $output );
		self::assertMatchesRegularExpression( '/MESSAGES:.*Failed: &lt;img src=x/s', $output );
		self::assertStringNotContainsString( '<img', $output );
	}

	/**
	 *	@dataProvider	provideModesWithoutMessage
	 */
	public function testRun_exception_hidesMessageInLiveMode( int $mode ): void
	{
		$output	= $this->runSite( $mode, $this->getFailingRequest() );
		self::assertStringContainsString( 'Error: The request could not be processed.', $output );
		self::assertMatchesRegularExpression( '/MESSAGES:.*The request could not be processed\./s', $output );
		self::assertStringNotContainsString( 'Failed: ', $output );
	}

	public function testRun_missingLanguageFile_showsPathOutsideLiveModeOnly(): void
	{
		$message	= 'Invalid language file "main"';
		$output		= $this->runSite( Environment::MODE_TEST, $this->getFailingRequest() );
		self::assertStringContainsString( $message.' (', $output );
		self::assertStringContainsString( 'locales/de/main.ini', $output );

		$output		= $this->runSite( Environment::MODE_LIVE, $this->getFailingRequest() );
		self::assertStringContainsString( $message.'<', $output );
		self::assertStringNotContainsString( 'locales/de/main.ini', $output );
	}

	public static function provideModesWithoutMessage(): array
	{
		return [
			'unknown'	=> [Environment::MODE_UNKNOWN],
			'live'		=> [Environment::MODE_LIVE],
			'live+dev'	=> [Environment::MODE_LIVE | Environment::MODE_DEV],
		];
	}

	/**
	 *	@dataProvider	provideModesWithoutDetails
	 */
	public function testRun_showException_hidesDetailsOutsideDevMode( int $mode ): void
	{
		$output	= $this->runSite( $mode, $this->getFailingRequest() + ['showException' => '1'] );
		self::assertStringContainsString( 'Error: ', $output );
		self::assertStringNotContainsString( 'exception-file', $output );
		self::assertStringNotContainsString( 'runSite', $output );
	}

	public function testRun_showException_showsDetailsInDevMode(): void
	{
		$output	= $this->runSite( Environment::MODE_DEV, $this->getFailingRequest() + ['showException' => '1'] );
		self::assertStringContainsString( 'exception-file', $output );
		self::assertStringNotContainsString( '<img', $output );
	}

	/**
	 *	@dataProvider	provideModesWithoutDetails
	 */
	public function testEnvironment_failingConstruction_hidesDetailsOutsideDevMode( int $mode ): void
	{
		$output	= $this->runSite( $mode, [], TRUE );
		self::assertStringContainsString( 'Internal Server Error', $output );
		self::assertStringNotContainsString( 'S3cretPassword', $output );
		self::assertStringNotContainsString( 'dbUser', $output );
		self::assertStringNotContainsString( 'Connection refused', $output );
	}

	public function testEnvironment_failingConstruction_showsDetailsInDevMode(): void
	{
		$output	= $this->runSite( Environment::MODE_DEV, [], TRUE );
		self::assertStringContainsString( 'Connection refused', $output );
		self::assertStringContainsString( 'exception-file', $output );
	}

	public function testRun_ajax_deniedRequest_doesNotCallAction(): void
	{
		$output	= $this->runAjax( ['HTTP_ORIGIN' => 'https://evil.example'] );
		self::assertStringContainsString( 'Access denied for remote AJAX requests', $output );
		self::assertStringNotContainsString( 'ACTION CALLED', $output );
	}

	public function testRun_ajax_getFromOwnPage_callsAction(): void
	{
		$output	= $this->runAjax( ['HTTP_SEC_FETCH_SITE' => 'same-origin'] );
		self::assertStringContainsString( 'ACTION CALLED', $output );
		self::assertStringNotContainsString( 'Access denied', $output );
	}

	public function testRun_api_failingOnInit_doesNotCallAction(): void
	{
		$output	= $this->runSite( Environment::MODE_LIVE, ['__controller' => 'api/failing', '__action' => 'run', '__contentOnly' => '1'] );
		self::assertStringContainsString( '"status":"exception"', $output );
		self::assertStringNotContainsString( 'Denied on init', $output );
		self::assertStringNotContainsString( 'ACTION CALLED', $output );
	}

	/**
	 *	@dataProvider	provideInvalidRequests
	 */
	public function testRun_invalidParameterTypes_areIgnored( array $request, string $expected = 'Not Found' ): void
	{
		$output	= $this->runSite( Environment::MODE_LIVE, $request + ['__contentOnly' => '1'] );
		self::assertStringContainsString( $expected, $output );
		self::assertStringNotContainsString( 'TypeError', $output );
		self::assertStringNotContainsString( 'Internal Server Error', $output );
	}

	public static function provideInvalidRequests(): array
	{
		$missing	= ['__controller' => 'missing'];
		return [
			'controller'	=> [['__controller' => ['1']]],
			'action'		=> [['__controller' => 'index', '__action' => ['1']]],
			'arguments'		=> [['__controller' => 'html/test', '__action' => 'test', '__arguments' => '1'], 'HTML'],
			'path'			=> [$missing + ['path' => ['1']]],
			'language'		=> [$missing + ['switchLanguageTo' => ['1']]],
		];
	}

	/**
	 *	@dataProvider	provideHosts
	 */
	public function testRun_hosts( bool $isAllowed, string $host, array $config ): void
	{
		$output	= $this->runSite( Environment::MODE_LIVE, ['__controller' => 'missing', '__contentOnly' => '1'], FALSE, ['HTTP_HOST' => $host], $config );
		if( $isAllowed )
			self::assertStringContainsString( 'Not Found', $output );
		else
			self::assertSame( 'Bad Request: Unknown host', $output );
	}

	public static function provideHosts(): array
	{
		$hosts	= ['app.hosts' => 'example.org, *.example.org'];
		return [
			'not configured'	=> [TRUE, 'evil.example', []],
			'empty'				=> [TRUE, 'evil.example', ['app.hosts' => ' ']],
			'allowed'			=> [TRUE, 'example.org:8080', $hosts],
			'no host'			=> [TRUE, '', $hosts],
			'denied'			=> [FALSE, 'evil.example', $hosts],
			'as array'			=> [FALSE, 'evil.example', ['app.hosts' => ['example.org']]],
			'only separator'	=> [FALSE, 'example.org', ['app.hosts' => ',']],
		];
	}

	/**
	 *	@dataProvider	provideSessionCookieSettings
	 */
	public function testRun_sessionCookie( string $https, array $config, bool $httpOnly, bool $secure, string $sameSite ): void
	{
		$output	= $this->runSite( Environment::MODE_LIVE, ['__controller' => 'missing'], FALSE, ['HTTPS' => $https], $config );
		self::assertSame( 1, preg_match( '/^COOKIE:(.+)$/m', $output, $matches ) );
		$params	= json_decode( $matches[1], TRUE, 512, JSON_THROW_ON_ERROR );
		self::assertSame( $httpOnly, $params['httponly'] );
		self::assertSame( $secure, $params['secure'] );
		self::assertSame( $sameSite, $params['samesite'] );
	}

	/**
	 *	Config values are strings, as provided by config file.
	 */
	public static function provideSessionCookieSettings(): array
	{
		return [
			'default, HTTP'			=> ['', [], TRUE, FALSE, 'Lax'],
			'default, HTTPS'		=> ['on', [], TRUE, TRUE, 'Lax'],
			'default, HTTPS off'	=> ['off', [], TRUE, FALSE, 'Lax'],
			'behind HTTPS proxy'	=> ['', ['session.cookie.secure' => '1'], TRUE, TRUE, 'Lax'],
			'all disabled'			=> ['on', [
				'session.cookie.httponly'	=> '',
				'session.cookie.secure'		=> '',
				'session.cookie.samesite'	=> '',
			], FALSE, FALSE, ''],
			'strict'				=> ['on', ['session.cookie.samesite' => 'strict'], TRUE, TRUE, 'Strict'],
			'none'					=> ['on', ['session.cookie.samesite' => 'None'], TRUE, TRUE, 'None'],
			'PHP config'			=> ['', [
				'php.session.cookie_httponly'	=> '0',
				'php.session.cookie_secure'		=> '1',
				'php.session.cookie_samesite'	=> 'Strict',
			], FALSE, TRUE, 'Strict'],
		];
	}

	public function testRun_sessionCookie_invalidSameSite_isReported(): void
	{
		$output	= $this->runSite( Environment::MODE_DEV, [], FALSE, [], ['session.cookie.samesite' => 'bogus'] );
		self::assertStringContainsString( 'Invalid value for session.cookie.samesite: Bogus', $output );
	}

	/**
	 *	@dataProvider	provideDisplayErrors
	 */
	public function testRun_displayErrors( ?string $value, int $display, int $reporting ): void
	{
		$config	= NULL === $value ? [] : ['system.display.errors' => $value];
		$output	= $this->runSite( Environment::MODE_LIVE, ['__controller' => 'missing', '__contentOnly' => '1'], FALSE, [], $config );
		self::assertStringContainsString( 'DISPLAY:'.$display.' REPORTING:'.$reporting, $output );
	}

	/**
	 *	Values are strings, as provided by config file.
	 */
	public static function provideDisplayErrors(): array
	{
		return [
			'not set'	=> [NULL, 1, E_ALL],
			'true'		=> ['1', 1, E_ALL],
			'false'		=> ['', 0, E_ALL & ~E_DEPRECATED],
			'"no"'		=> ['no', 0, E_ALL & ~E_DEPRECATED],
		];
	}

	/**
	 *	@return		array<string,array<int>>
	 */
	public static function provideModesWithoutDetails(): array
	{
		return [
			'unknown'	=> [Environment::MODE_UNKNOWN],
			'test'		=> [Environment::MODE_TEST],
			'stage'		=> [Environment::MODE_STAGE],
			'live'		=> [Environment::MODE_LIVE],
			'live+dev'	=> [Environment::MODE_LIVE | Environment::MODE_DEV],
		];
	}

	protected function runAjax( array $headers ): string
	{
		return $this->runSite(
			Environment::MODE_LIVE,
			['__controller' => 'ajax/protected', '__action' => 'run'],
			FALSE,
			$headers + ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']
		);
	}

	protected function getFailingRequest(): array
	{
		return [
			'__controller'	=> 'index',
			'__action'		=> 'fail',
			'__arguments'	=> [self::SCRIPT],
		];
	}

	/**
	 *	Runs site in own process and returns its standard output.
	 *	Exception arguments are enabled to have secrets within stack traces.
	 */
	protected function runSite( int $mode, array $request, bool $failOnInit = FALSE, array $server = [], array $config = [] ): string
	{
		$settings	= ['mode' => $mode, 'request' => $request, 'failOnInit' => $failOnInit, 'server' => $server, 'config' => $config];
		$process	= proc_open( [
			PHP_BINARY,
			'-d', 'zend.exception_ignore_args=0',
			'-d', 'log_errors=0',
			dirname( __DIR__, 3 ).'/assets/runSite.php',
			json_encode( $settings, JSON_THROW_ON_ERROR ),
		], [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes );
		self::assertIsResource( $process );
		$output	= (string) stream_get_contents( $pipes[1] );
		fclose( $pipes[1] );
		proc_close( $process );
		return $output;
	}
}
