<?php

declare(strict_types=1);

namespace CeusMedia\HydrogenFrameworkUnitTest\Environment;

/**
 *	@coversDefaultClass	\CeusMedia\HydrogenFramework\Environment
 */
class CloseTest extends TestCase
{
	/**
	 *	@covers		::close
	 */
	public function testClose_unbindsResources_andCanBeRepeated(): void
	{
		self::assertNotNull( $this->env->get( 'runtime', FALSE ) );
		$this->env->close( [], TRUE );
		$this->env->close( [], TRUE );
		self::assertNull( $this->env->get( 'runtime', FALSE ) );
		self::assertNull( $this->env->get( 'config', FALSE ) );
	}
}
