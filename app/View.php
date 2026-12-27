<?php
declare(strict_types=1);

namespace App;

final class View
{
    public static function part(string $name, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require ROOT . "/views/$name.php";
            return (string) ob_get_clean();
        } catch (\Throwable $t) {
            ob_end_clean();
            throw $t;
        }
    }

    public static function show(string $name, array $data = [], string $layout = 'layout'): void
    {
        $data['content'] = self::part($name, $data);
        echo self::part($layout, $data);
    }
}
