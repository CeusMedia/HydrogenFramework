<?php /** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnused */

/**
 *	Handler to call event for registered hooks.
 *
 *	@category		Library
 *	@package		CeusMedia.HydrogenFramework.Environment.Resource
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker (ceusmedia.de)
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/HydrogenFramework
 */

namespace CeusMedia\HydrogenFramework\Environment\Resource;

use CeusMedia\Common\Alg\Obj\Factory;
use CeusMedia\HydrogenFramework\Environment;
use CeusMedia\HydrogenFramework\Environment\Resource\Module\Definition as ModuleDefinition;
use CeusMedia\HydrogenFramework\Environment\Resource\Module\Definition\Hook as ModuleHookDefinition;
use CeusMedia\HydrogenFramework\Hook;
use CeusMedia\HydrogenFramework\View\Helper\ExceptionPage as ExceptionPageHelper;
use DomainException;
use Exception;
use ReflectionException;
use RuntimeException;

/**
 *	The Captain is giving orders, depending on the changes of the situation.
 *	On every reported or spotted change he is able to shout out some commands if suitable.
 *
 *	In technical terms:
 *	The Caption is the event handler on the ship.
 *	On every called event it will call hooks if attached to event.
 *
 *	A hook can be defined by a module configuration and relates to a hook resource and event.
 *	A hook can be called by its resource and event name.
 *	To apply a hook within a context, a context object can be given.
 *
 *	Example:
 *
 *	The module Manage:Customer:Project defines this hook:
 *
 *		<hook type="resource" resource="CustomerManager" event="registerTabs">
 *			View_Manage_Customer_Project::___onRegisterTab
 *		</hook>
 *
 *	and implements this hook in its view class View_Manage_Customer_Project:
 *
 *		public static function ___onRegisterTab( Environment $env, object $context, $context, array % $payload ){...}
 *
 *	The module Manage:Customer calls this event in the render method of its view class View_Manage_Customer:
 *
 *		$env->getModules()->callHook( "CustomerManager", "registerTabs", $view, $payload );
 *
 *	So, the module Manage:Customer:Project is able to append its tab to the given view of module
 *  Manage:Customer, which is now able to include the projects tab while showing a customer.
 *
 *	@category		Library
 *	@package		CeusMedia.HydrogenFramework.Environment.Resource
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker (ceusmedia.de)
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/HydrogenFramework
 *	@todo			code documentation
 */
class Captain
{
	public const int LEVEL_UNKNOWN		= 0;
	public const int LEVEL_TOP			= 1;
	public const int LEVEL_START		= 1;
	public const int LEVEL_HIGHEST		= 2;
	public const int LEVEL_HIGH			= 3;
	public const int LEVEL_HIGHER		= 4;
	public const int LEVEL_MID			= 5;
	public const int LEVEL_LOWER		= 6;
	public const int LEVEL_LOW			= 7;
	public const int LEVEL_LOWEST		= 8;
	public const int LEVEL_BOTTOM		= 9;
	public const int LEVEL_END			= 9;

	public const array LEVELS	= [
		self::LEVEL_UNKNOWN,
		self::LEVEL_TOP,
		self::LEVEL_START,
		self::LEVEL_HIGHEST,
		self::LEVEL_HIGH,
		self::LEVEL_HIGHER,
		self::LEVEL_MID,
		self::LEVEL_LOWER,
		self::LEVEL_LOW,
		self::LEVEL_LOWEST,
		self::LEVEL_BOTTOM,
		self::LEVEL_END,
	];

	/**	@var		Environment			$env			Environment object */
	protected Environment $env;

	/**	@var		array								$disabledHooks	List of disabled hooks */
	protected array $disabledHooks		= [];

	/**	@var		boolean								$logCalls		Flag: log hook calls */
	protected bool $logCalls			= FALSE;

	/**	@var		array								$openHooks		List of hooks open right now */
	protected array $openHooks			= [];

	/**
	 *	Constructor.
	 *	@access		public
	 *	@param		Environment			$env			Environment object
	 *	@return		void
	 */
	public function __construct( Environment $env )
	{
		$this->env	= $env;
	}

	/**
	 *	Trigger an event hooked by modules on load.
	 *	Events are defined by a resource key (= a scope) and an event key (= a trigger key).
	 *	Example: resource "Auth" and event "onLogout" will call all hook class methods, defined in
	 *	module definitions by <code><hook resource="Auth" event"onLogout">MyModuleHook::onAuthLogout</hook></code>.
	 *
	 *	There are 2 ways of carrying data between the hooked callback method and the calling object: context and payload.
	 *
	 * 	The context can provide a prepared data object or the calling object itself to the hook callback method.
	 *	The hook can read from and write into this given context object.
	 *
	 * 	The more strict way is to use a prepared payload list reference, which is a prepared array.
	 *	The payload list is an array (map) to work on within the hook callback method.
	 *	The calling object method can interpret/use the payload changes afterward.
	 *
	 *	@param		string		$resource		Name of resource (e.G. Page or View)
	 *	@param		string		$event			Name of hook event (e.G. onBuild or onRenderContent)
	 *	@param		object|NULL	$context		Context object, will be available inside hook as $context
	 *	@param		array|NULL	$payload		Map of hook payload data, will be available inside hook as $payload
	 *	@param-out	array		$payload
	 *	@return		bool|NULL					TRUE if hook is chain-breaking, FALSE if hook is disabled or non-chain-breaking, NULL if no modules installed or no hooks defined
	 *	@throws		RuntimeException			if given static class method is not existing
	 *	@throws		RuntimeException			if method call produces stdout output, for example warnings and notices
	 *	@throws		RuntimeException			if method call is throwing an exception
	 *	@throws		DomainException
	 *	@throws		ReflectionException
	 */
	public function callHook( string $resource, string $event, ?object $context = NULL, ?array & $payload = NULL ): ?bool
	{
		$payload	??= [];
		return $this->callHookWithPayload( $resource, $event, $context ?? $this, $payload );
	}

	/**
	 *	...
	 *	@access		public
	 *	@param		string		$resource		Name of resource (e.G. Page or View)
	 *	@param		string		$event			Name of hook event (e.G. onBuild or onRenderContent)
	 *	@param		object		$context		Context object, will be available inside hook as $context
	 *	@param		array		$payload		Map of hook payload data, will be available inside hook as $payload
	 *	@return		bool|NULL					TRUE if hook is chain-breaking, FALSE if hook is disabled or non-chain-breaking, NULL if no modules installed or no hooks defined
	 *	@throws		RuntimeException			if given static class method is not existing
	 *	@throws		RuntimeException			if method call produces stdout output, for example warnings and notices
	 *	@throws		RuntimeException			if method call is throwing an exception
	 *	@throws		DomainException
	 *	@throws		ReflectionException
	 */
	public function callHookWithPayload( string $resource, string $event, object $context, array & $payload = [] ): ?bool
	{
		if( !$this->env->hasModules() && [] === $this->customHooks )
			return NULL;
		if( array_key_exists( $resource."::".$event, $this->disabledHooks ) )					//  skip disabled hook
			return FALSE;
		if( array_key_exists( $resource.'::'.$event, $this->openHooks ) )						//  avoid recursion
			return FALSE;

		$this->openHooks[$resource.'::'.$event]	= microtime( TRUE );
		if( $this->logCalls ){
			$message	= microtime( TRUE ).' '.$resource.'>'.$event.PHP_EOL;
			$logFile	= $this->env->uri.$this->env->getPath( 'logs' ).'hook_calls.log';
			error_log( $message, 3, $logFile );
		}

		try{
			$hooks	= $this->collectHooks( $resource, $event );
			return $this->fetchCollectedResourceEventHooks( $hooks, $context, $payload );
		}
		finally{
			unset( $this->openHooks[$resource.'::'.$event] );									//  release event, even if no hook has been called
		}
	}

	/**
	 *	Adds hook from disable list.
	 *	@access		public
	 *	@param		string		$resource		Name of resource (e.G. Page or View)
	 *	@param		string		$event			Name of hook event (e.G. onBuild or onRenderContent)
	 *	@return 	boolean
	 */
	public function disableHook( string $resource, string $event ): bool
	{
		$key	= $resource."::".$event;
		if( array_key_exists( $key, $this->disabledHooks ) )
			return FALSE;
		$this->disabledHooks[$key]	= TRUE;
		return TRUE;
	}

	/**
	 *	Removed hook from disable list.
	 *	@access		public
	 *	@param		string		$resource		Name of resource (e.G. Page or View)
	 *	@param		string		$event			Name of hook event (e.G. onBuild or onRenderContent)
	 *	@return 	boolean
	 */
	public function enableHook( string $resource, string $event ): bool
	{
		$key	= $resource."::".$event;
		if( !array_key_exists( $key, $this->disabledHooks ) )
			return FALSE;
		unset( $this->disabledHooks[$key] );
		return TRUE;
	}

	/**
	 *	Set activity of logging of hook calls.
	 *	@access		public
	 *	@param		boolean		$log		Flag: Activate logging of hook calls (disabled by default)
	 *	@return		self
	 */
	public function setLogCalls( bool $log = TRUE ): self
	{
		$this->logCalls	= $log;
		return $this;
	}

	/** @var array<string,array<string,array<ModuleHookDefinition>>> $customHooks */
	protected array $customHooks	= [];

	public function registerCustomHook( ModuleHookDefinition $hook ): static
	{
		if( !array_key_exists( $hook->resource, $this->customHooks ) )
			$this->customHooks[$hook->resource]	= [];
		if( !array_key_exists( $hook->event, $this->customHooks[$hook->resource] ) )
			$this->customHooks[$hook->resource][$hook->event]	= [];
		$this->customHooks[$hook->resource][$hook->event][] = $hook;
		return $this;
	}

	/**
	 *	...
	 *	@access		public
	 *	@param		string		$resource
	 *	@param		string		$event
	 *	@return		array<int,array<int,object{resource: string, event: string, moduleId: string, function: string}>>
	 */
	public function collectHooks( string $resource, string $event ): array
	{
		$hooks = array_fill( 0, 9, [] );											//  prepare hook list with levels (0-9)
		/** @var ModuleDefinition $module */
		foreach( $this->env->getModules()->getAll() as $module ){
			if( !isset( $module->hooks[$resource][$event] ) )
				continue;

			//  @todo is this still needed? does: convert hook list of this module to array, if string
			if( !is_array( $module->hooks[$resource][$event] ) )
				$module->hooks[$resource][$event] = [$module->hooks[$resource][$event]];

			foreach( $module->hooks[$resource][$event] as $hook ){
				$hooks[$hook->level][] = (object) [
					'moduleId'	=> $module->id,
					'event'		=> $event,
					'resource'	=> $resource,
					'function'	=> $hook->callback,
				];
			}
		}

		$customHooks	= $this->customHooks[$resource][$event] ?? [];
		foreach( $customHooks as $hook ){
			$hooks[$hook->level][] = (object) [
				'moduleId'	=> 'Fake_'.uniqid( '', true ),
				'event'		=> $event,
				'resource'	=> $resource,
				'function'	=> $hook->callback,
			];
		}
		return array_filter( array_map( static function( $levelHooks ){
			return 0 !== count( $levelHooks ) ? $levelHooks : NULL;
		}, $hooks ) );
	}

	/**
	 *	@param		array<int,array<int,object{resource: string, event: string, moduleId: string, function: string}>>		$hooks
	 *	@param		object		$context
	 *	@param		array		$payload
	 *	@return		bool
	 *	@throws		RuntimeException		if given static class method is not existing
	 *	@throws		RuntimeException		if method call produces stdout output, for example warnings and notices
	 *	@throws		RuntimeException		if method call is throwing an exception
	 *	@throws		ReflectionException
	 */
	protected function fetchCollectedResourceEventHooks( array $hooks, object $context, array & $payload): bool
	{
		$isHandled	= FALSE;
		$regexMethod = "/^([a-z0-9_\\\]+)::([a-z0-9_]+)$/i";
		foreach( $hooks as $levelHooks ){
			foreach( $levelHooks as $hook ){
				if( 0 === strlen( $hook->function ) )
					continue;
				$resource	= $hook->resource;
				$event		= $hook->event;
				$function	= $hook->function;
				$bufferLevel	= ob_get_level();														//  remember output buffer level before hook
				$module		= NULL;																		//  forget module of hook before
				try {
					/** @var ?ModuleDefinition $module */
					$module		= $this->env->getModules()->get( $hook->moduleId, TRUE, FALSE );

					$callback	= explode( "::", $function );
					if( !preg_match( $regexMethod, $function ) )
						throw new RuntimeException( 'Format of hook function is invalid or outdated' );
					if( !class_exists( $callback[0] ) )
						throw new RuntimeException( 'Hook handling class ' . $callback[0] . ' is not existing' );
					if( !method_exists( $callback[0], $callback[1] ) )
						throw new RuntimeException( 'Hook handling function ' . $function . ' is not existing' );
//					if( !is_callable( [$callback[0], $callback[1]] ) )
//						throw new RuntimeException( 'Hook handling function ' . $function . ' is not callable' );

					ob_start();

					/** @var Hook $hookObject */
					$hookObject	= Factory::createObject( $callback[0], [$this->env, $context] );
					$hookObject->setPayload( $payload );

					if( NULL !== $module )
						$hookObject->setModule( $module );

					$result		= $hookObject->fetch( $callback[1] );
					$payload	= $hookObject->getPayload() ?? [];
					$isHandled	= $isHandled || TRUE === $result;									//  other hooks on same level must not revoke

					$this->env->getRuntime()->reach( vsprintf(
						'<!--Resource_Module_Library_Local::call-->Hook: %s@%s: %s',
						[$event, $resource, $hook->moduleId]
					) );

					$stdout		= (string) ob_get_clean();
					$this->handleStdoutOfResourceEventHookCall( $stdout, $resource, $event, $module );
				} catch( Exception $e ){
					while( ob_get_level() > $bufferLevel )											//  close only output buffers opened since then
						ob_end_clean();
					$messageParams	= [$module->id ?? 'unknown', $resource, $event, $e->getMessage()];
					$this->handleExceptionOfResourceEventHookCall( $e, $resource, $event, $module );
					if( $this->env->has( 'messenger' ) ){
						$message	= vsprintf( 'Call on event %3$s@%2$s hooked by module %1$s failed: %4$s', $messageParams );
						if( !ExceptionPageHelper::areMessagesAllowed( $this->env ) )						//  has been noted and logged already
							$message	= ExceptionPageHelper::$neutralMessage;
						$this->env->getMessenger()?->noteFailure( htmlspecialchars( $message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) );
						$this->env->getLog()?->logException( $e );
					} else
						throw new RuntimeException( vsprintf( 'Hook %s::%s@%s failed: %s', $messageParams ), 0, $e );
				} finally {
					unset( $this->openHooks[$resource.'::'.$event] );
				}
			}
			if( $isHandled )
				return TRUE;
		}
		return FALSE;
	}

	/**
	 *	@param		Exception			$e
	 *	@param		string				$resource
	 *	@param		string				$event
	 *	@param		?ModuleDefinition	$module
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function handleExceptionOfResourceEventHookCall( Exception $e, string $resource, string $event, ?ModuleDefinition $module ): void
	{
		$this->env->getLog()?->logException( $e );

//		$message	= 'Hook %1$s::%2$s@%3$s failed: %4$s';
//		$message	= 'Call on resource event hook %3$s@%2$s, hooked by module %1$s, failed: %4$s';
		$message	= 'Fetching resource event hook %1$s>>%2$s>>%3$s failed: %4$s';
		$message	= sprintf( $message, $module->id ?? 'unknown', $resource, $event, $e->getMessage() );
		if( !$this->env->has( 'messenger' ) )
			throw new RuntimeException( $message, 0, $e );
		$message	= ExceptionPageHelper::getVisibleMessage( $this->env, $e, $message );
		$this->env->getMessenger()?->noteFailure( htmlspecialchars( $message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) );
	}

	/**
	 *	...
	 *	@access		protected
	 *	@param		string				$stdout
	 *	@param		string				$resource
	 *	@param		string				$event
	 *	@param		?ModuleDefinition	$module
	 *	@return		void
	 *	@throws		RuntimeException	if environment has no messenger
	 *	@throws		ReflectionException
	 */
	protected function handleStdoutOfResourceEventHookCall( string $stdout, string $resource, string $event, ?ModuleDefinition $module ): void
	{
		if( 0 === strlen( trim( $stdout ) ) )
			return;
		$this->env->getLog()?->log( 'notice', $stdout, (object) [
			'resource'	=> $resource,
			'event'		=> $event,
			'module'	=> $module
		] );
		if( !$this->env->has( 'messenger' ) )
			throw new RuntimeException( $stdout );
		$this->env->getMessenger()?->noteNotice( vsprintf(
			'Call on event %2$s@%1$s hooked by module %3$s reported: <pre>%4$s</pre>',
			array_map( static function( string $value ): string{
				return htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
			}, [$resource, $event, $module->id ?? 'unknown', $stdout] )
		) );
	}
}
