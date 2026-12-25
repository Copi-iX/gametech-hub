<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../src/clientes_form.php';

final class ClientesFormTest extends TestCase
{
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Laura Gómez', 'email' => 'laura@example.com',
            'telefono' => '', 'empresa' => '', 'estado' => 'cliente',
            'origen' => 'web', 'notas' => '', 'proximo_contacto' => '',
            'usuario_id' => 1,
        ], $cambios);
    }

    public function testDatosValidosNoDanErrores(): void
    {
        $this->assertSame([], validar_cliente($this->datosValidos(), false, []));
    }

    public function testNombreVacio(): void
    {
        $e = validar_cliente($this->datosValidos(['nombre' => '']), false, []);
        $this->assertContains('El nombre es obligatorio.', $e);
    }

    public function testEmailInvalido(): void
    {
        $e = validar_cliente($this->datosValidos(['email' => 'no-es-email']), false, []);
        $this->assertContains('El email no es válido.', $e);
    }

    public function testEstadoFueraDeLaListaBlanca(): void
    {
        $e = validar_cliente($this->datosValidos(['estado' => 'hacker']), false, []);
        $this->assertContains('Estado no válido.', $e);
    }

    public function testFechaImposible(): void
    {
        $e = validar_cliente($this->datosValidos(['proximo_contacto' => '2026-02-31']), false, []);
        $this->assertContains('La fecha de próximo contacto no es válida.', $e);
    }

    public function testAdminDebeElegirVendedorExistente(): void
    {
        $e = validar_cliente($this->datosValidos(['usuario_id' => 99]), true, [1, 2]);
        $this->assertContains('Debes asignar un vendedor válido.', $e);

        $this->assertSame([], validar_cliente($this->datosValidos(['usuario_id' => 2]), true, [1, 2]));
    }

    public function testVendedorNoNecesitaElegirVendedor(): void
    {
        $this->assertSame([], validar_cliente($this->datosValidos(['usuario_id' => false]), false, []));
    }

    public function testDatosDesdePostLimpiaEspacios(): void
    {
        $d = datos_cliente_desde_post(['nombre' => '  Ana  ', 'usuario_id' => '5']);
        $this->assertSame('Ana', $d['nombre']);
        $this->assertSame(5, $d['usuario_id']);
    }

    public function testDatosDesdePostIgnoraArreglos(): void
    {
        $d = datos_cliente_desde_post(['nombre' => ['x']]);
        $this->assertSame('', $d['nombre']);
    }
}