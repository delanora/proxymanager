<?php

declare(strict_types=1);

namespace App\Logs;

/**
 * Período de consulta a partir dos filtros da tela: hoje, ontem, 7d, 30d ou personalizado (de/até, dias inteiros).
 */
final class Periodo
{
    public const OPCOES = ['hoje' => 'Hoje', 'ontem' => 'Ontem', '7d' => 'Últimos 7 dias', '30d' => 'Últimos 30 dias', 'personalizado' => 'Personalizado'];

    private function __construct(
        public readonly string $tipo,
        public readonly int $inicio,
        public readonly int $fim,       // exclusivo
        public readonly string $de,     // Y-m-d
        public readonly string $ate,    // Y-m-d
    ) {
    }

    public static function de(string $tipo, string $de = '', string $ate = '', ?int $agora = null, int $maxDias = 90): self
    {
        $agora ??= time();
        $hoje = (new \DateTimeImmutable('@' . $agora))->setTimezone(new \DateTimeZone(date_default_timezone_get()))->setTime(0, 0);
        $tipo = isset(self::OPCOES[$tipo]) ? $tipo : 'hoje';

        [$ini, $fimDia] = match ($tipo) {
            'ontem' => [$hoje->modify('-1 day'), $hoje->modify('-1 day')],
            '7d'    => [$hoje->modify('-6 days'), $hoje],
            '30d'   => [$hoje->modify('-29 days'), $hoje],
            'personalizado' => [self::data($de) ?? $hoje, self::data($ate) ?? $hoje],
            default => [$hoje, $hoje],
        };
        if ($fimDia < $ini) {
            [$ini, $fimDia] = [$fimDia, $ini];
        }
        $limite = $hoje->modify('-' . ($maxDias - 1) . ' days');
        if ($ini < $limite) {
            $ini = $limite;
        }
        if ($fimDia > $hoje) {
            $fimDia = $hoje;
        }

        return new self($tipo, $ini->getTimestamp(), $fimDia->modify('+1 day')->getTimestamp(), $ini->format('Y-m-d'), $fimDia->format('Y-m-d'));
    }

    public function descricao(): string
    {
        $de = date('d/m/Y', $this->inicio);
        $ate = date('d/m/Y', $this->fim - 1);
        return $de === $ate ? $de : "{$de} a {$ate}";
    }

    private static function data(string $v): ?\DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v, new \DateTimeZone(date_default_timezone_get()));
        return $d !== false && $d->format('Y-m-d') === $v ? $d : null;
    }
}
