<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../src/csv.php';

final class CsvTest extends TestCase
{
    /**
     * @dataProvider peligrosos
     */
    public function testNeutralizaFormulas(string $entrada): void
    {
        $this->assertSame("'" . $entrada, celda_segura($entrada));
    }

    public static function peligrosos(): array
    {
        return [
            'igual'     => ['=1+1'],
            'hyperlink' => ['=HYPERLINK("http://x.com","clic")'],
            'suma'      => ['+573001234567'],
            'resta'     => ['-2+3'],
            'arroba'    => ['@SUM(A1)'],
            'tab'       => ["\t=1+1"],
        ];
    }

    public function testTextoNormalNoCambia(): void
    {
        $this->assertSame('Laura Gómez', celda_segura('Laura Gómez'));
    }

    public function testNullYVacioDevuelvenVacio(): void
    {
        $this->assertSame('', celda_segura(null));
        $this->assertSame('', celda_segura(''));
    }

    public function testNumerosSeConvierten(): void
    {
        $this->assertSame('42', celda_segura(42));
    }
}