<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

/**
 *	Language Class of Framework Hydrogen.
 *
 *	Copyright (c) 2007-2026 Christian Würker (ceusmedia.de)
 *
 *	This program is free software: you can redistribute it and/or modify
 *	it under the terms of the GNU General Public License as published by
 *	the Free Software Foundation, either version 3 of the License, or
 *	(at your option) any later version.
 *
 *	This program is distributed in the hope that it will be useful,
 *	but WITHOUT ANY WARRANTY; without even the implied warranty of
 *	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *	GNU General Public License for more details.
 *
 *	You should have received a copy of the GNU General Public License
 *	along with this program.  If not, see <https://www.gnu.org/licenses/>.
 *
 *	@category		Library
 *	@package		CeusMedia.HydrogenFramework.Environment.Resource
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker (ceusmedia.de)
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/HydrogenFramework
 */

namespace CeusMedia\HydrogenFramework\Environment\Resource;

use CeusMedia\Common\FS\File\INI\Reader as IniFileReader;
use CeusMedia\Common\FS\File\Reader as FileReader;
use CeusMedia\Common\FS\Folder\Lister as FolderLister;
use CeusMedia\HydrogenFramework\Environment;
use CeusMedia\HydrogenFramework\View\Helper\ExceptionPage as ExceptionPageHelper;

use ReflectionException;
use RuntimeException;
use InvalidArgumentException;
use DomainException;

/**
 *	Language Class of Framework Hydrogen.
 *	@category		Library
 *	@package		CeusMedia.HydrogenFramework.Environment.Resource
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker (ceusmedia.de)
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/HydrogenFramework
 */
class Language
{
	/**	@var		string					$fileExtension		File extension of language files (default: ini) */
	static public string $fileExtension		= 'ini';

	/**	@var		array					$data				Array of loaded Language File Definitions */
	protected array $data;

	/**	@var		string					$defaultLanguage	Configured default language */
	protected string $defaultLanguage		= '';

	/**	@var		Environment				$env				Application Environment Object */
	protected Environment $env;

	/**	@var		string					$filePath			Path to Language Files */
	protected string $filePath;

	/**	@var		string					$language			Currently det language, default: default language, may be set by modules or request, later */
	protected string $language				= '';

	/**	@var		array					$languages			List of allowed Languages */
	protected array $languages				= [];

	/**
	 *	Constructor.
	 *	Uses config::path.locales and defaults to 'locales/'.
	 *	@access		public
	 *	@param		Environment			$env			Application Environment Object
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	public function __construct( Environment $env )
	{
		$this->env			= $env;

		$this->detectPathToLocales();
		$this->indexAllowedLanguages();
		$this->detectDefaultLanguage();

		if( $this->env->has( 'session' ) ){													//  app has session support
			$this->applyRequestedLanguageToSession() && $this->redirectToReferer();					//  try to save selection and got back
			$sessionLanguage	= $this->env->getSession()->get( 'language', '' );		//  get currently stored language in session
			if( '' !== $sessionLanguage && $this->isAllowedLanguage( $sessionLanguage ) )			//  language is valid
				$language	= $sessionLanguage;														//  take language from session
		}

		$this->setLanguage( $language ?? $this->defaultLanguage );							//  finally, set evaluated language and load main language file

//		@todo remove: title is not longer existing in environment
//		$words	= $this->getWords( 'main', FALSE );
//		if( !empty( $words['main']['title'] ) )
//			$env->title	= $words['main']['title'];
	}

	/**
	 *	Returns configured default language.
	 *	@access		public
	 *	@return		string
	 */
	public function getDefaultLanguage(): string
	{
		return $this->defaultLanguage;
	}

	/**
	 *	Returns selected Language.
	 *	@access		public
	 *	@return		string
	 */
	public function getLanguage(): string
	{
		return $this->language;
	}

	/**
	 *	Returns selected Language.
	 *	@access		public
	 *	@return		string
	 */
	public function getLanguagePath(): string
	{
		return $this->filePath.$this->language.'/';
	}

	/**
	 *	Returns list of allowed languages.
	 *	@access		public
	 *	@return		array
	 */
	public function getLanguages(): array
	{
		return $this->languages;
	}

	/**
	 *	Returns array of language sections within a language topic.
	 *	@access		public
	 *	@param		string		$topic			Topic of Language
	 *	@param		bool		$strict			Flag: throw exceptions on error, default: yes
	 *	@param		bool		$force			Flag: show error messages on error and strict mode is off, default: yes
	 *	@return		array
	 *	@throws		RuntimeException if language topic is not loaded/existing and strict is on
	 */
	public function getWords( string $topic, bool $strict = TRUE, bool $force = TRUE ): array
	{
		if( !strlen( trim( $topic ) ) )
			throw new InvalidArgumentException( "getWords: Topic cannot be empty" );

		if( !isset( $this->data[$topic] ) )
			$this->load( $topic, $strict, $force );
		if( isset( $this->data[$topic] ) )
			return $this->data[$topic];

		$message	= 'Invalid language topic "'.$topic.'"';
		if( $strict )
			throw new RuntimeException( $message, 221 );
		if( $force && $this->env->has( 'messenger' ) )
			$this->env->getMessenger()?->noteFailure( $message );
		return [];
	}

	/**
	 *	Returns map of language pairs with a language section of a language topic.
	 *	@access		public
	 *	@param		string		$topic			Topic of Language
	 *	@param		string		$section		Section of Language
	 *	@param		bool		$strict			Flag: throw exceptions on error, default: yes
	 *	@param		bool		$force			Flag: show error messages on error and strict mode is off, default: yes
	 *	@return		array
	 *	@throws		RuntimeException if language section is not existing and strict is on
	 */
	public function getSection( string $topic, string $section, bool $strict = TRUE, bool $force = TRUE ): array
	{
		$sections	= $this->getWords( $topic, $strict, $force );
		if( isset( $sections[$section] ) )
			return $sections[$section];
		$message	= 'Invalid language section "'.$section.'" in topic "'.$topic.'"';
		if( $strict )
			throw new RuntimeException( $message, 221 );
		if( $force && $this->env->has( 'messenger' ) )
			$this->env->getMessenger()?->noteFailure( $message );
		return [];
	}

	/**
	 *	Indicates whether words for a topic are available.
	 *	@access		public
	 *	@param		string		$topic		Topic of language
	 *	@return		bool
	 */
	public function hasWords( string $topic ): bool
	{
		return isset( $this->data[$topic] );
	}

	/**
	 *	Indicates whether given language is an allowed language.
	 *	@access		public
	 *	@param		string		$language		Language to check
	 *	@return		bool
	 */
	public function isAllowedLanguage( string $language ): bool
	{
		return in_array( $language, $this->languages, TRUE );
	}

	/**
	 *	Loads Language File by Topic.
	 *	@access		public
	 *	@param		string		$topic			Topic of Language
	 *	@param		bool		$strict			Flag: throw Exception if language file is not existing, default: no
	 *	@param		bool		$force			Flag: show error if language file is not existing and strict mode is off, default: no
	 *	@return		array		Map of loaded words
	 *	@throws		RuntimeException if language file is not existing (and strict is on)
	 *	@todo		improve error handling
	 */
	public function load( string $topic, bool $strict = FALSE, bool $force = FALSE ): array
	{
		if( !strlen( trim( $topic ) ) )
			throw new InvalidArgumentException( "Topic cannot be empty" );
		$this->env->getRuntime()->reach( 'Resource_Language::load('.$topic.')' );
		$fileName	= $this->getFilenameOfLanguage( $topic );
		$reader		= new FileReader( $fileName, FALSE );
		$data		= [];
		if( $reader->exists() )	{
			$string	= $reader->readString() ?? '';
			$this->env->getRuntime()->reach( 'Resource_Language::load('.$topic.'): loaded file' );
			/** @var string $string */
			$string	= preg_replace( "/\s;[^\n]+\n+/", "\n", $string );
			/** @var string $string */
			$string	= preg_replace( "/\n;[^\n]+\n/Us", "\n", $string );
#			$plain	= preg_replace( '/".+"/U', "", $string );
			if( !preg_match( '/".*;.*"/U', $string ) ){
				$dataFromString	= @parse_ini_string( $string, TRUE, INI_SCANNER_RAW );
				if( $dataFromString !== FALSE )
					foreach( $dataFromString as $section => $pairs )
						foreach( $pairs as $key => $value )
							$data[$section][$key]	= preg_replace( '/^"(.*)"\s*$/', '\\1', $value );
				$this->env->getRuntime()->reach( 'Resource_Language::load: '.$topic.' @mode1' );
			}
			if( empty( $data ) ){
				$data	= IniFileReader::loadArray( $fileName, TRUE );
				$this->env->getRuntime()->reach( 'Resource_Language::load: '.$topic.' @mode2' );
			}
			$this->data[$topic]	= $data;
		}
		else{
			$message	= 'Invalid language file "'.$topic.'" ('.$fileName.')';
			if( $strict )
				throw new RuntimeException( $message, 221 );
			if( $force && $this->env->has( 'messenger' ) ){
				if( !ExceptionPageHelper::areMessagesAllowed( $this->env ) ){						//  do not show path to visitors
					error_log( $message );
					$message	= 'Invalid language file "'.$topic.'"';
				}
				$this->env->getMessenger()?->noteFailure( $message );
			}
		}
		$this->env->getRuntime()->reach( 'Resource_Language: end' );
		return $data;
	}

	/**
	 *	Sets a Language.
	 *	@access		public
	 *	@param		string		$language		Language to select
	 *	@return		self
	 *	@throws		DomainException				if language is not supported
	 */
	public function setLanguage( string $language ): self
	{
		if( 0 !== count( $this->languages ) ){
			$language	= strtolower( $language );
			if( !$this->isAllowedLanguage( $language ) )
				throw new DomainException( 'Language "'.$language.'" is not supported' );
			$this->data		= [];
			$this->language	= $language;
			$this->load( 'main', FALSE );
		}
		return $this;
	}

	//  --  PROTECTED  --  //

	/**
	 *	Store requested language in session.
	 *	Call hook Language::changeLanguage (with payload 'language').
	 *	Indicates whether language has been changed by return value.
	 *	@return		bool
	 *	@throws		ReflectionException
	 */
	protected function applyRequestedLanguageToSession(): bool
	{
		if( !$this->env->has( 'session' ) )
			return FALSE;

		$switchTo	= $this->env->getRequest()->get( 'switchLanguageTo', '' );
		$switchTo	= is_string( $switchTo ) ? trim( $switchTo ) : '';
		if( '' === $switchTo || !$this->isAllowedLanguage( $switchTo ) )
			return FALSE;

		$this->env->getSession()->set( 'language', $switchTo );
		$payload	= ['language' => $switchTo];
		$this->env->getCaptain()->callHookWithPayload( 'Language', 'changeLanguage', $this, $payload );
		return TRUE;
	}

	/**
	 *	Read path to locale files, arranged in languages.
	 *	Takes 'locales/', if not configured.
	 *	Binds to current env base path.
	 *	@return		void
	 *	@throws		RuntimeException		if evaluated path is not existing
	 */
	protected function detectPathToLocales(): void
	{
		$this->filePath	= $this->env->uri.'locales/';												//  assume default folder name
		$config			= $this->env->getConfig();
		if( $config->has( 'path.locales' ) )													//  a locales folder has been configured
			$this->filePath	= $this->env->uri.$config->get( 'path.locales' );					//  take the configured folder name
		if( !file_exists( $this->filePath ) ){														//  locales folder is not existing
			$message	= sprintf( 'Locales folder "%s" is missing', $this->filePath );
			throw new RuntimeException( $message );													//  quit with exception
		}
	}

	/**
	 *	Reads default language from config.
	 *	Fallbacks: en? if not allowed --> first of allowed languages
	 *	@param		string		$fallback		Default: en
	 *	@return		void
	 */
	protected function detectDefaultLanguage( string $fallback = 'en' ): void
	{
		$defaultLanguage	= $this->env->getConfig()->get( 'locale.default', $fallback );
		if( !$this->isAllowedLanguage( $defaultLanguage ) )
			$defaultLanguage	= current( $this->languages );
		$this->defaultLanguage	= $defaultLanguage;
	}

	/**
	 *	Returns File Name of Language Topic.
	 *	@access		protected
	 *	@param		string		$topic			Topic of Language
	 *	@return		string
	 */
	protected function getFilenameOfLanguage( string $topic ): string
	{
		$ext	= strlen( trim( static::$fileExtension ) ) ? '.'.trim( static::$fileExtension ) : '';
		return $this->filePath.$this->language.'/'.$topic.$ext;
	}

	/**
	 *	Read allowed languages from config or by existing locale folders.
	 *	@return void
	 */
	protected function indexAllowedLanguages(): void
	{
		$configuredLanguages	= $this->env->getConfig()->get( 'locale.allowed', '' );	//  get allowed languages from config
		if( '' !== $configuredLanguages ){															//  allowed languages have been set
			$this->languages	= array_map( function( string $language ): string {					//  iterate extracted languages
				return trim( $language );															//  save language without surrounding spaces
			}, explode( ',', $configuredLanguages ) );										//  on allowed languages from config
			return;
		}
		foreach( FolderLister::getFolderList( $this->filePath ) as $folder )						//  iterate found locale folders
			$this->languages[]	= $folder->getFilename();											//  save locale folder as language
	}

	/**
	 *	Redirects to former page by referer.
	 *	Exists app after sending Location header.
	 *	@return void
	 */
	protected function redirectToReferer(): void
	{
		if( !empty( $_SERVER['HTTP_REFERER'] ) ){
			$referer = $_SERVER['HTTP_REFERER'];
			if( !str_contains( $referer, 'switchLanguageTo' ) ){
				header( 'Location: '.$referer );
				exit;
			}
		}
	}
}
