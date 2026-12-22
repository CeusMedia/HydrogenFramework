<?php

/**
 *	Helper to render a page for an uncaught exception.
 *
 *	Copyright (c) 2026 Christian Würker (ceusmedia.de)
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
 *	@package		CeusMedia.HydrogenFramework.View.Helper
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2026 Christian Würker (ceusmedia.de)
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/HydrogenFramework
 */
namespace CeusMedia\HydrogenFramework\View\Helper;

use CeusMedia\Common\UI\HTML\Exception\Page as HtmlExceptionPage;
use CeusMedia\Common\UI\HTML\PageFrame as HtmlPageFrame;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment;
use Throwable;

/**
 *	Helper to render a page for an uncaught exception.
 *	Exception details, like message and stack trace, can contain secrets and are shown in development mode, only.
 *	In any other mode a neutral page is shown and the exception is noted in PHP error log.
 *	@category		Library
 *	@package		CeusMedia.HydrogenFramework.View.Helper
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2026 Christian Würker (ceusmedia.de)
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/HydrogenFramework
 */
class ExceptionPage
{
	/**
	 *	Indicates whether exception details may be shown to the client.
	 *	This is FALSE as long as the environment has not detected its mode.
	 *	@access		public
	 *	@param		Environment		$env		Environment object
	 *	@return		bool
	 */
	public static function areDetailsAllowed( Environment $env ): bool
	{
		return $env->isInDevMode() && !$env->isInLiveMode();
	}

	/**
	 *	Notes exception in PHP error log.
	 *	Skips stack trace, since its arguments can contain secrets.
	 *	@access		public
	 *	@param		Throwable		$e
	 *	@return		void
	 */
	public static function log( Throwable $e ): void
	{
		error_log( sprintf( '%s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine() ) );
	}

	/**
	 *	@access		public
	 *	@param		Environment		$env		Environment object
	 *	@param		Throwable		$e			Exception to render page for
	 *	@return		string
	 */
	public static function render( Environment $env, Throwable $e ): string
	{
		if( self::areDetailsAllowed( $env ) )
			return HtmlExceptionPage::render( $e );

		self::log( $e );

		$page	= new HtmlPageFrame();
		$page->setTitle( 'Internal Server Error' );
		$page->addBody( HtmlTag::create( 'h2', 'Internal Server Error' ) );
		$page->addBody( HtmlTag::create( 'p', 'The request could not be processed. Please try again later.' ) );
		return $page->build();
	}
}
