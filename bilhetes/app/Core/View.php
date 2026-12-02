<?php
namespace App\Core;

class View
{
    /** 'Modulo::nome' -> app/Modules/Modulo/Views/nome.php ; 'layouts/main' -> app/Views/layouts/main.php */
    private static function file($template)
    {
        if (strpos($template, '::') !== false) {
            list($module, $name) = explode('::', $template, 2);
            return BL_APP . '/Modules/' . $module . '/Views/' . $name . '.php';
        }
        return BL_APP . '/Views/' . $template . '.php';
    }

    private static function capture($template, array $data)
    {
        $__file = self::file($template);
        if (!is_file($__file)) {
            throw new \RuntimeException('Vista não encontrada: ' . $template);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        include $__file;
        return (string) ob_get_clean();
    }

    public static function render($template, array $data = [], $layout = 'layouts/main')
    {
        $content = self::capture($template, $data);
        if ($layout === null) {
            echo $content;
            return;
        }
        $data['content'] = $content;
        echo self::capture($layout, $data);
    }
}
