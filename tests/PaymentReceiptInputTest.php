<?php
declare(strict_types=1);

use App\Http\Input\PaymentReceiptInput;
use PHPUnit\Framework\TestCase;

final class PaymentReceiptInputTest extends TestCase
{
    public function testCardAcceptsTerminalAndAmountWithoutAnExternalReferenceOrDate(): void
    {
        $payment = PaymentReceiptInput::from('Tarjeta', [
            'terminal_tarjeta' => ' 001-ab ',
            'monto_tarjeta' => '175',
            'intento_tarjeta' => str_repeat('a', 32),
        ]);

        self::assertNotNull($payment);
        self::assertSame('001-AB', $payment->terminal);
        self::assertSame('175.00', $payment->amount);
        self::assertNull($payment->reference);
        $payment->assertAmount(175.00);
    }

    public function testCardAmountMustMatchTheAmountToCollect(): void
    {
        $payment = PaymentReceiptInput::from('Tarjeta', [
            'terminal_tarjeta' => '001',
            'monto_tarjeta' => '100',
            'intento_tarjeta' => str_repeat('b', 32),
        ]);

        self::assertNotNull($payment);
        $this->expectException(InvalidArgumentException::class);
        $payment->assertAmount(125.00);
    }

    public function testTransferStillRequiresItsBankReference(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PaymentReceiptInput::from('Transferencia', [
            'monto_transferencia' => '175',
            'intento_transferencia' => str_repeat('c', 32),
        ]);
    }
}
