<?php

declare(strict_types=1);

namespace App\Logs;

use App\Listas\Dominio;

/**
 * Agrupa as negadas por domínio-base (assets.msn.com e arc.msn.com -> msn.com) e classifica cada endereço:
 *   pendente  - continua bloqueado e não foi marcado como ruído (o que interessa)
 *   ignorado  - coberto por uma regra de ruído
 *   liberado  - foi liberado no painel depois das tentativas
 */
final class Negados
{
    /**
     * @param list<array<string, mixed>> $linhas   resultado de Consulta::negadosPorDominioIp()
     * @param list<string>               $ignorados regras de ruído
     * @param list<string>               $liberados regras ativas no painel
     * @return list<array{base: string, requisicoes: int, maquinas: list<string>, ultimo: int, situacao: string,
     *                    enderecos: list<array{dominio: string, requisicoes: int, maquinas: int, ultimo: int, situacao: string, regra: ?string}>}>
     */
    public static function agrupar(array $linhas, array $ignorados, array $liberados): array
    {
        $porEndereco = [];
        foreach ($linhas as $l) {
            $d = (string) $l['dominio'];
            $e = $porEndereco[$d] ?? ['dominio' => $d, 'requisicoes' => 0, 'ips' => [], 'ultimo' => 0];
            $e['requisicoes'] += (int) $l['requisicoes'];
            $e['ips'][(string) $l['ip']] = true;
            $e['ultimo'] = max($e['ultimo'], (int) $l['ultimo']);
            $porEndereco[$d] = $e;
        }

        $grupos = [];
        foreach ($porEndereco as $d => $e) {
            if (($r = Dominio::cobertoPorAlguma($d, $liberados)) !== null) {
                [$situacao, $regra] = ['liberado', $r];
            } elseif (($r = Dominio::cobertoPorAlguma($d, $ignorados)) !== null) {
                [$situacao, $regra] = ['ignorado', $r];
            } else {
                [$situacao, $regra] = ['pendente', null];
            }
            $base = Dominio::base($d) ?: '(sem domínio)';
            $g = $grupos[$base] ?? ['base' => $base, 'requisicoes' => 0, 'ips' => [], 'ultimo' => 0, 'enderecos' => []];
            $g['requisicoes'] += $e['requisicoes'];
            $g['ips'] += $e['ips'];
            $g['ultimo'] = max($g['ultimo'], $e['ultimo']);
            $g['enderecos'][] = [
                'dominio' => $d, 'requisicoes' => $e['requisicoes'], 'maquinas' => count($e['ips']),
                'ultimo' => $e['ultimo'], 'situacao' => $situacao, 'regra' => $regra,
            ];
            $grupos[$base] = $g;
        }

        $out = [];
        foreach ($grupos as $g) {
            usort($g['enderecos'], static fn (array $a, array $b): int => $b['requisicoes'] <=> $a['requisicoes']);
            $situacoes = array_unique(array_column($g['enderecos'], 'situacao'));
            $out[] = [
                'base'        => $g['base'],
                'requisicoes' => $g['requisicoes'],
                'maquinas'    => array_keys($g['ips']),
                'ultimo'      => $g['ultimo'],
                'situacao'    => in_array('pendente', $situacoes, true) ? 'pendente' : (count($situacoes) === 1 ? $situacoes[0] : 'misto'),
                'enderecos'   => $g['enderecos'],
            ];
        }
        usort($out, static fn (array $a, array $b): int => $b['requisicoes'] <=> $a['requisicoes'] ?: strcmp($a['base'], $b['base']));

        return $out;
    }

    /**
     * Separa requisições por hora em liberadas, negadas (pendentes) e ruído ignorado.
     *
     * @param list<array<string, mixed>> $linhas resultado de Consulta::porHoraDominio()
     * @param list<string>               $ignorados
     * @return array<int, array{liberadas: int, negadas: int, ruido: int}> hora (epoch) => contagens
     */
    public static function porHora(array $linhas, array $ignorados): array
    {
        $cache = [];
        $out = [];
        foreach ($linhas as $l) {
            $h = (int) $l['hora'];
            $out[$h] ??= ['liberadas' => 0, 'negadas' => 0, 'ruido' => 0];
            $n = (int) $l['requisicoes'];
            if (!(int) $l['negado']) {
                $out[$h]['liberadas'] += $n;
                continue;
            }
            $d = (string) $l['dominio'];
            $cache[$d] ??= Dominio::cobertoPorAlguma($d, $ignorados) !== null;
            $out[$h][$cache[$d] ? 'ruido' : 'negadas'] += $n;
        }
        ksort($out);
        return $out;
    }
}
