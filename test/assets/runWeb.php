<?php

/**
 *	Starts web runner with an environment failing on construction, in an own process.
 *	Used by Run\WebTest. Expects a JSON object as first argument:
 *	- displayErrors:	value of runner setting
 *	- class:			class of exception or error to throw
 */

use CeusMedia\HydrogenFramework\Application\Web\Site;
use CeusMedia\HydrogenFramework\Run\Web as WebRunner;

require_once dirname( __DIR__, 2 ).'/vendor/autoload.php';

$settings	= json_decode( $argv[1], TRUE, 512, JSON_THROW_ON_ERROR );

class FailingEnvironment
{
	public static string $class;

	public function __construct()
	{
		throw new self::$class( 'Secret message' );
	}
}
FailingEnvironment::$class	= $settings['class'];
Site::$classEnvironment		= FailingEnvironment::class;

ob_start();
$runner	= new WebRunner();
$runner->displayErrors	= $settings['displayErrors'];
$runner->paths			= ['vendor' => dirname( __DIR__, 2 ).'/vendor/', 'classes' => __DIR__.'/app/classes/'];
$runner->go();
$output	= ob_get_clean();
print( 'STATUS:'.http_response_code().PHP_EOL.$output );
