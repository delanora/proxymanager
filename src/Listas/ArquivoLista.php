<?php

declare(strict_types=1);

namespace App\Listas;

/**
 * Leitura e geração dos arquivos de lista do Squid.
 */
final class ArquivoLista
{
    /** Entradas (linhas que não são vazias nem comentários) de um conteúdo de lista. @return list<string> */
    public static function entradas(string $conteudo): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\n|\r/', $conteudo) ?: [] as $linha) {
            $linha = trim($linha);
            if ($linha !== '' && !str_starts_with($linha, '#')) {
                $out[] = $linha;
            }
        }

        return $out;
    }

    /**
     * Lê a lista agrupada pelos comentários: cada "# Nome" abre um grupo; entradas antes de qualquer
     * comentário ficam no grupo $padrao. Linhas de cabeçalho geradas pelo painel são ignoradas.
     *
     * @return array<string, list<string>> grupo => entradas, na ordem do arquivo
     */
    public static function grupos(string $conteudo, string $padrao = 'Geral'): array
    {
        $grupos = [];
        $atual = $padrao;
        foreach (preg_split('/\r\n|\n|\r/', $conteudo) ?: [] as $linha) {
            $linha = trim($linha);
            if ($linha === '') {
                continue;
            }
            if (str_starts_with($linha, '#')) {
                $nome = trim(ltrim($linha, '#'));
                if ($nome !== '' && !str_starts_with($nome, '!')) {
                    $atual = self::nomeGrupo($nome);
                }
                continue;
            }
            $grupos[$atual][] = $linha;
        }

        return $grupos;
    }

    /**
     * Gera o conteúdo do arquivo. Linhas de cabeçalho começam com "#!" para não virarem grupo na leitura.
     *
     * @param array<string, list<string>> $grupos grupo => entradas (grupo '' = sem título)
     */
    public static function gerar(array $grupos, string $usuario, string $quando): string
    {
        $txt = "#! Lista gerada pelo painel proxymanager em {$quando} por {$usuario}.\n"
            . "#! Não edite à mão: alterações feitas fora do painel são desfeitas na próxima aplicação.\n";
        foreach ($grupos as $nome => $entradas) {
            if ($entradas === []) {
                continue;
            }
            $txt .= "\n" . ($nome !== '' ? '# ' . self::nomeGrupo($nome) . "\n" : '');
            $txt .= implode("\n", $entradas) . "\n";
        }

        return $txt;
    }

    /** Nome de grupo seguro para virar comentário (uma linha, sem caracteres de controle). */
    public static function nomeGrupo(string $nome): string
    {
        $nome = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $nome));
        $nome = (string) preg_replace('/\s+/u', ' ', $nome);

        return mb_substr(ltrim($nome, '#! '), 0, 60);
    }

    /**
     * Diferença entre o que está no arquivo e o que vai entrar.
     *
     * @param list<string> $atual
     * @param list<string> $novo
     * @return array{entram: list<string>, saem: list<string>}
     */
    public static function diferenca(array $atual, array $novo): array
    {
        return [
            'entram' => array_values(array_diff($novo, $atual)),
            'saem'   => array_values(array_diff($atual, $novo)),
        ];
    }
}
