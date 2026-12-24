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

	/** @var bool $catchErrors Flag: convert PHP errors, like warnings, to exceptions */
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

	/**
	 *	Error handler, converting PHP errors to exceptions.
	 *	Leaves errors to PHP, if they are not to be reported or have been suppressed with the @-operator.
	 *	Deprecations are left to PHP, too, since they do not affect execution and are often caused by dependencies.
	 *	@param		int			$errno
	 *	@param		string		$errMsg
	 *	@param		string		$errFile
	 *	@param		int			$errLine
	 *	@param		array		$errContext		Not provided by PHP anymore, since PHP 8
	 *	@return		bool|NULL
	 *	@throws		ErrorException
	 */
	public function handleErrorAsException( int $errno, string $errMsg, string $errFile, int $errLine, array $errContext = [] ): ?bool
	{
		if( 0 === ( error_reporting() & $errno ) )								// since PHP 8, @-operator does not reduce level to 0
			return FALSE;
		if( 0 !== ( $errno & ( E_DEPRECATED | E_USER_DEPRECATED ) ) )
			return FALSE;
		throw new ErrorException( $errMsg, 0, $errno, $errFile, $errLine );
	}

	// --  PRIVATE  --  //
	private function setupEnvironment(): void
	{
	 	$pathVendor	= rtrim( $this->paths['vendor'] ?? 'vendor', '/' ).'/';
		if( !file_exists( $pathVendor ) )
		 	die( 'Please install first, using composer!' );
		require_once $pathVendor.'autoload.php';
//		require_once $pathVendor.'ceus-media/common/src/compat8.php';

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
