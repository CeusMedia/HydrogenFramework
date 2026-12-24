<?php

/**
 *	Runs web application in an own process, since error handling of environment and site ends with exit.
 *	Used by SiteTest. Expects a JSON object as first argument:
 *	- mode:			environment mode, see Environment::MODES
 *	- request:		map of request parameters
 *	- server:		map of additional server variables, like HTTP headers
 *	- config:		map of config pairs to set after loading config file
 *	- failOnInit:	flag: throw exception during construction of environment
 */

use CeusMedia\Common\Loader;
use CeusMedia\HydrogenFramework\Application\Web\Site;
use CeusMedia\HydrogenFramework\Controller\Ajax as AjaxController;
use CeusMedia\HydrogenFramework\Controller\Api as ApiController;
use CeusMedia\HydrogenFramework\Controller\Web as WebController;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;

require_once dirname( __DIR__, 2 ).'/vendor/autoload.php';

$settings	= json_decode( $argv[1], TRUE, 512, JSON_THROW_ON_ERROR );
$_GET		= $settings['request'] ?? [];
$_SERVER	= array_merge( $_SERVER, $settings['server'] ?? [] );
ini_set( 'display_errors', '1' );
error_reporting( E_ALL & ~E_DEPRECATED );
putenv( 'HTTP_HOST='.( $settings['server']['HTTP_HOST'] ?? 'localhost' ) );
putenv( 'HTTP_ACCEPT=text/html' );
putenv( 'HTTPS='.( $settings['server']['HTTPS'] ?? '' ) );

class Controller_Index extends WebController
{
	public function fail( string $text = '' ): void
	{
		throw new RuntimeException( 'Failed: '.$text );
	}
}

class Controller_Ajax_Protected extends AjaxController
{
	protected bool $exitAfterwards	= FALSE;

	public function run(): void
	{
		$this->respondData( 'ACTION CALLED' );
	}
}

class Controller_Api_Failing extends ApiController
{
	protected bool $exitAfterwards	= FALSE;

	public function run(): void
	{
		$this->respondData( 'ACTION CALLED' );
	}

	protected function __onInit(): void
	{
		throw new RuntimeException( 'Denied on init' );
	}
}

class RunSiteEnvironment extends WebEnvironment
{
	public static int $testMode		= 0;
	public static bool $failOnInit	= FALSE;
	public static array $testConfig	= [];

	protected function checkRequestedHost(): void
	{
		foreach( self::$testConfig as $key => $value )								//  first call after loading config file
			$this->config->set( $key, $value );
		parent::checkRequestedHost();
	}

	protected function detectMode(): static
	{
		$this->mode	= self::$testMode;
		return $this;
	}

	protected function initDatabase(): static
	{
		if( self::$failOnInit )
			$this->connect( 'dbUser', 'S3cretPassword' );
		return $this;
	}

	private function connect( string $username, string $password ): void
	{
		throw new RuntimeException( 'Connection refused' );
	}
}

RunSiteEnvironment::$testMode	= $settings['mode'];
RunSiteEnvironment::$failOnInit	= $settings['failOnInit'] ?? FALSE;
RunSiteEnvironment::$testConfig	= $settings['config'] ?? [];

Loader::create( 'php', __DIR__.'/app/classes' )->register();
$env	= new RunSiteEnvironment( ['pathApp' => '', 'uri' => __DIR__.'/app/', 'isTest' => TRUE] );

register_shutdown_function( static function() use ( $env ): void {
	print( PHP_EOL.'COOKIE:'.json_encode( session_get_cookie_params() ) );
	print( PHP_EOL.'DISPLAY:'.(int) ini_get( 'display_errors' ).' REPORTING:'.error_reporting() );
	try{
		print( PHP_EOL.'MESSAGES:'.$env->getMessenger()?->buildMessages() );
	}
	catch( DomainException ){}													//  environment has been closed after regular run
} );
( new Site( $env ) )->run();
