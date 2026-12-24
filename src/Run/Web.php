<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

namespace CeusMedia\HydrogenFramework\Run;

use CeusMedia\Common\Loader;
use CeusMedia\Common\UI\HTML\Exception\Page as ExceptionPage;
use CeusMedia\HydrogenFramework\Application\Web\Site as WebApp;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use CeusMedia\HydrogenFramework\View\Helper\ExceptionPage as ExceptionPageHelper;
use ErrorException;
use Throwable;

class Web
{
	public ?int $errorReporting				= NULL;

	/** @var bool|NULL $displayErrors Flag: show PHP errors and details of exceptions on start, for development only */
	public ?bool $displayErrors				= NULL;

	public bool $catchErrors				= FALSE;

	public ?string $configFile				= NULL;

	public string $classFileExtension		= 'php';

	public ?string $classRouter				= NULL;

	public ?string $defaultTimezone			= NULL;

	public array $paths						= [];

	public string $pathVendor				= 'vendor/';

	protected WebApp $app;

	public function go(): void
	{
		try{
			$this->setupErrorHandling();
			$this->setupEnvironment();

			$app	= new WebApp();												//  create default website application instance
			$app->run();														//  and run it
		}
		catch( Throwable $t ){													//  an uncaught exception happened
			if( !headers_sent() )
				http_response_code( 500 );
			if( TRUE === $this->displayErrors )
				ExceptionPage::display( $t );									//  display report page with call stack
			else																//  mode of environment is not known here
				print( ExceptionPageHelper::renderNeutral( $t ) );				//  display neutral page and note exception in error log
		}
	}

	public function handleErrorAsException( int $errno, string $errMsg, string $errFile, int $errLine, array $errContext ): ?bool
	{
		if( 0 === error_reporting() )											// error was suppressed with the @-operator
			return FALSE;
		throw new ErrorException( $errMsg, 0, $errno, $errFile, $errLine );
	}

	// --  PRIVATE  --  //
	private function setupEnvironment(): void
	{
	 	$pathVendor	= rtrim( $this->paths['vendor'] ?? 'vendor', '/' ).'/';
		if( !file_exists( $pathVendor ) )
		 	die( 'Please install first, using composer!' );

		if( NULL !== $this->defaultTimezone )
			date_default_timezone_set( $this->defaultTimezone );				//  set default time zone

		if( NULL !== $this->configFile )										//  an alternative config file has been set
			WebEnvironment::$configFile   = $this->configFile;					//  set alternative config file in environment

		if( NULL !== $this->classRouter )										//  an alternative router class has been set
			WebEnvironment::$classRouter  = $this->classRouter;					//  set alternative router class in environment

		if( 0 !== count( $this->paths ) )
			WebEnvironment::$defaultPaths	= $this->paths + WebEnvironment::$defaultPaths;

		$classExt	= $this->classFileExtension;
		$classPath	= WebEnvironment::$defaultPaths['classes'];
		Loader::create( $classExt, $classPath )->register();					//  register autoloader for project classes
	}

	private function setupErrorHandling(): void
	{
		if( NULL !== $this->errorReporting )
			error_reporting( $this->errorReporting );
		if( NULL !== $this->displayErrors )
			ini_set( 'display_errors', $this->displayErrors ? 'On' : 'Off' );
		if( !$this->catchErrors )
			return;
		$callable	= [$this, 'handleErrorAsException'];
		if( is_callable( $callable ) )
			set_error_handler( $callable );
	}
}
