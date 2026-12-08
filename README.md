# Krivoshein Falling Snow

Снег на сайте WordPress: точки и шестиконечные снежинки на canvas, глубина, ветер, расписание с 1 декабря по 15 января. Блок и шорткод рисуют снег внутри одной секции.

Настройки: **Настройки → Falling Snow**. Каталожная страница для ревью описана в `readme.txt`.

## Установка

Скопируйте папку `krivoshein-falling-snow` в `wp-content/plugins/` и включите плагин.

Обновление с 1.3 переносит включение, цвет и количество при первой загрузке нового кода. Отдельно выключать плагин не нужно.

## Сборка

```bash
composer install
composer phpcs
bash bin/build-zip.sh
```

В zip не входят `.git`, `.wordpress-org`, `vendor`, `tests` и файлы для phpcs. Картинки каталога лежат в `.wordpress-org/`.

Рабочий slug: `krivoshein-falling-snow`. Перед отправкой в каталог WordPress.org slug нужно подтвердить: `falling-snow` занят.

## Хуки

* `krivoshein_snow_should_display`
* `krivoshein_snow_config`
* `krivoshein_snow_migrated`

Лицензия: GPLv2 or later.
