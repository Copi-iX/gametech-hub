<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../src/fechas.php';

final class FechasTest extends TestCase
{
    public function testAceptaFechaReal(): void
    {
        $this->assertTrue(fecha_valida('2026-12-25'));
    }

    public function testRechazaDiaInexistente(): void
    {
        $this->assertFalse(fecha_valida('2026-02-31'));
    }

    public function testAceptaBisiesto(): void
    {
        $this->assertTrue(fecha_valida('2028-02-29'));
        $this->assertFalse(fecha_valida('2027-02-29'));
    }

    public function testRechazaFormatoIncorrecto(): void
    {
        $this->assertFalse(fecha_valida('25/12/2026'));
        $this->assertFalse(fecha_valida('2026-1-5'));
        $this->assertFalse(fecha_valida(''));
        $this->assertFalse(fecha_valida('hola'));
    }
}