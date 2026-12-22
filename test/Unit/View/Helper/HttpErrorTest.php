<?php

declare(strict_types=1);

namespace CeusMedia\HydrogenFrameworkUnitTest\View\Helper;

use CeusMedia\Common\Exception\HTTP\Client as HttpClientException;
use CeusMedia\HydrogenFramework\Environment;
use CeusMedia\HydrogenFramework\View\Helper\HttpError;
use PHPUnit\Framework\TestCase;

/**
 *	@coversDefaultClass	\CeusMedia\HydrogenFramework\View\Helper\HttpError
 */
class HttpErrorTest extends TestCase
{
	public function testRender_withoutException(): void
	{
		self::assertSame( '', ( new HttpError( $this->createStub( Environment::class ) ) )->render() );
	}

	public function testRender_escapesAllTexts(): void
	{
		$exception	= HttpClientException::create( '<b>message</b>', 404 )
			->setDescription( '<img src=x onerror="alert(1)">' )
			->setSuggestion( "<svg onload='alert(2)'>" );

		$helper	= new HttpError( $this->createStub( Environment::class ) );
		$html	= $helper->setException( $exception )->render();

		self::assertStringContainsString( '<h2>&lt;b&gt;message&lt;/b&gt;</h2>', $html );
		self::assertStringContainsString( '&lt;img src=x onerror=&quot;alert(1)&quot;&gt;', $html );
		self::assertStringContainsString( '&lt;svg onload=', $html );
		self::assertStringNotContainsString( '<img', $html );
		self::assertStringNotContainsString( '<svg', $html );
	}
}
