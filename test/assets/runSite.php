<?php

/**
 *	Runs web application in an own process, since error handling of environment and site ends with exit.
 *	Used by SiteTest. Expects a JSON object as first argument:
 *	- mode:			environment mode, see Environment::MODES
 *	- request:		map of request parameters
 *	- failOnInit:	flag: throw exception during construction of environment
 */

use CeusMedia\Common\Loader;
use CeusMedia\HydrogenFramework\Application\Web\Site;
use CeusMedia\HydrogenFramework\Controller\Web as WebController;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;

require_once dirname( __DIR__, 2 ).'/vendor/autoload.php';

$settings	= json_decode( $argv[1], TRUE, 512, JSON_THROW_ON_ERROR );
$_GET		= $settings['request'] ?? [];
putenv( 'HTTP_HOST=localhost' );
putenv( 'HTTP_ACCEPT=text/html' );

class Controller_Index extends WebController
{
	public function fail( string $text = '' ): void
	{
		throw new RuntimeException( 'Failed: '.$text );
	}
}

class RunSiteEnvironment extends WebEnvironment
{
	public static int $testMode		= 0;
	public static bool $failOnInit	= FALSE;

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

Loader::create( 'php', __DIR__.'/app/classes' )->register();
$env	= new RunSiteEnvironment( ['pathApp' => '', 'uri' => __DIR__.'/app/', 'isTest' => TRUE] );

register_shutdown_function( static function() use ( $env ): void {
	print( PHP_EOL.'MESSAGES:'.$env->getMessenger()?->buildMessages() );
} );
( new Site( $env ) )->run();
