<?php
namespace GT\Promise\Test;

use GT\Promise\Chain\ThenChain;
use GT\Promise\Chain\CatchChain;
use GT\Promise\Chain\ChainFunctionTypeError;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ChainCallbackContractTest extends TestCase {
	public function testAbsentCallbacksPreserveRejectionAndReturnNoResolution():void {
		$chain = new ThenChain(null, null);
		$reason = new RuntimeException("failure");
		self::assertNull($chain->callOnResolved("value"));
		self::assertSame($reason, $chain->callOnRejected($reason));
	}

	public function testNullableAndUnionCallbacksAcceptTheirDeclaredValues():void {
		$nullable = new ThenChain(fn(?string $value) => $value, null);
		$nullable->checkResolutionCallbackType(null);
		self::assertNull($nullable->callOnResolved(null));
		$union = new ThenChain(fn(int|string $value) => $value, null);
		$union->checkResolutionCallbackType(42);
		self::assertSame(42, $union->callOnResolved(42));
	}

	public function testNonNullableCallbackRejectsNullBeforeInvocation():void {
		$chain = new ThenChain(fn(string $value) => $value, null);
		self::expectException(ChainFunctionTypeError::class);
		self::expectExceptionMessage("not nullable");
		$chain->checkResolutionCallbackType(null);
	}

	public function testNumericValuesAreAcceptedForStringCallbacks():void {
		$chain = new ThenChain(fn(string $value) => $value, null);
		$chain->checkResolutionCallbackType(12);
		self::assertSame("12", $chain->callOnResolved(12));
		$chain->checkResolutionCallbackType(1.5);
		self::assertSame("1.5", $chain->callOnResolved(1.5));
	}

	public function testNumericStringsAreAcceptedForFloatCallbacks():void {
		$chain = new ThenChain(fn(float $value) => $value, null);
		$chain->checkResolutionCallbackType("12.5");
		self::assertSame(12.5, $chain->callOnResolved("12.5"));
	}
}
