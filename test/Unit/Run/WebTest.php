<?php

declare(strict_types=1);

namespace CeusMedia\HydrogenFrameworkUnitTest\Run;

use CeusMedia\HydrogenFramework\View\Helper\ExceptionPage;
use Error;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 *	@coversDefaultClass	\CeusMedia\HydrogenFramework\Run\Web
 */
class WebTest extends TestCase
{
	/**
	 *	@covers			::go
	 *	@dataProvider	provideSettingsWithoutDetails
	 */
	public function testGo_failing_showsNeutralPage( ?bool $displayErrors, string $class ): void
	{
		[$output, $log]	= $this->runWeb( $displayErrors, $class );
		self::assertStringContainsString( 'STATUS:500', $output );
		self::assertStringContainsString( ExceptionPage::$neutralMessage, $output );
		self::assertStringNotContainsString( 'Secret message', $output );
		self::assertStringNotContainsString( 'runWeb.php', $output );
		self::assertStringContainsString( $class.': Secret message in ', $log );
	}

	/**
	 *	@covers			::go
	 */
	public function testGo_failing_showsDetailsIfEnabled(): void
	{
		[$output]	= $this->runWeb( TRUE, RuntimeException::class );
		self::assertStringContainsString( 'STATUS:500', $output );
		self::assertStringContainsString( 'Secret message', $output );
	}

	public static function provideSettingsWithoutDetails(): array
	{
		return [
			'not set, exception'	=> [NULL, RuntimeException::class],
			'disabled, exception'	=> [FALSE, RuntimeException::class],
			'not set, error'		=> [NULL, Error::class],
		];
	}

	/**
	 *	@return		array<string>		Output and content of error log
	 */
	protected function runWeb( ?bool $displayErrors, string $class ): array
	{
		$logFile	= (string) tempnam( sys_get_temp_dir(), 'log' );
		$process	= proc_open( [
			PHP_BINARY,
			'-d', 'display_errors=0',
			'-d', 'log_errors=1',
			'-d', 'error_log='.$logFile,
			dirname( __DIR__, 2 ).'/assets/runWeb.php',
			json_encode( ['displayErrors' => $displayErrors, 'class' => $class], JSON_THROW_ON_ERROR ),
		], [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes );
		self::assertIsResource( $process );
		$output	= (string) stream_get_contents( $pipes[1] );
		fclose( $pipes[1] );
		proc_close( $process );
		$log	= (string) file_get_contents( $logFile );
		unlink( $logFile );
		return [$output, $log];
	}
}
