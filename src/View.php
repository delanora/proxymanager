<?php

declare(strict_types=1);

namespace App;

/**
 * Templates em PHP puro. Toda variável exibida deve passar por e().
 */
final class View
{
    public function __construct(private readonly string $dir)
    {
    }

    /** @param array<string, mixed> $vars */
    public function render(string $template, array $vars = [], ?string $layout = 'painel/layout'): string
    {
        $content = $this->renderFile($template, $vars);

        return $layout === null ? $content : $this->renderFile($layout, $vars + ['content' => $content]);
    }

    /** @param array<string, mixed> $vars */
    private function renderFile(string $template, array $vars): string
    {
        if (!preg_match('#^[a-z0-9_/]+$#', $template)) {
            throw new \InvalidArgumentException('Nome de template inválido');
        }

        $file = "{$this->dir}/{$template}.php";
        $render = static function (string $__file, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            ob_start();
            try {
                require $__file;
                return (string) ob_get_clean();
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
        };

        return $render($file, $vars);
    }
}
