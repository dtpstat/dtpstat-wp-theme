# Развёртывание DTPStat: WordPress, фронтенд карты и API

Это инструкция по **связке компонентов**. Детали, ограничения и восстановление серверной установки WordPress находятся в [INSTALLER.md](INSTALLER.md). В [README.md](README.md) — обзор пакета.

| Компонент | Репозиторий | Назначение |
|---|---|---|
| WordPress + тема `dtpstat` и плагин `dtpstat-fund` | [dtpstat-wp-theme](https://github.com/dtpstat/dtpstat-wp-theme) | Страницы, публикации, медиа, оформление и iframe |
| Статический фронтенд | [website-frontend-mask](https://github.com/dtpstat/website-frontend-mask) | Карта и страницы отдельных ДТП (TypeScript → `dist/`) |
| Backend API | [dtpstat-map](https://github.com/dtpstat/dtpstat-map) | Данные для карты (разворачивается самостоятельно) |

Важное различие: **iframe карты на главной** записан в контенте WordPress, а **iframe карточек ДТП** `/dtp/<id>/` строится дочерней темой. Поэтому у них два отдельных параметра конфигурации; их значения могут совпадать (как на текущем сайте).

## 1. Установка пакета в уже установленный WordPress

Требуется одиночный WordPress (не multisite) с рабочими `wp-config.php` и WP-CLI, запуск непосредственно на сервере, а также Python ≥ 3.8, Bash, PHP CLI с расширениями, rsync и утилита экспорта БД. Новый `bin/install.sh` **не** устанавливает ядро WordPress, **не** поднимает Docker Compose и не поддерживает старые параметры `--external`, `--wp`, `--admin-pass`, `--reset` или `--force`.

```bash
git clone https://github.com/dtpstat/dtpstat-wp-theme.git /var/www/dtpstat-wp-theme
cd /var/www/dtpstat-wp-theme
# Только для нового checkout: не перезаписывать существующий .env и symlink.
if [ ! -e .env ] && [ ! -L .env ]; then
  install -m 0600 wordpress.env.example .env
fi
# Проверить и при необходимости отредактировать URL в .env.

# Проверка без изменения контента сайта:
bash bin/install.sh \
  --wp-path /var/www/wp \
  --wp-cli-phar /var/www/dtpstat-wp-theme/wp-cli.phar \
  --check
```

**До первого `--check`** проверьте `<repo>/.env` (он создаётся из `wordpress.env.example` выше; см. раздел 3): установщик проверит обязательные внешние URL и целевой PHP-конфиг без записи. При настоящей установке генерация выполняется после резервной копии `wp-content`.

Команды запускать от владельца файлов WordPress. Для использования установленного `wp` в PATH вместо `--wp-cli-phar` допустим `--wp-bin /usr/local/bin/wp`. Если сайт отличается от `home`, целевой URL можно указать через `--url https://example.org`.

Для пустого по контенту WordPress после успешной проверки запустите ту же команду **без `--check`**. Если остались только штатные записи WordPress, и вы намерены их удалить, добавьте `--remove-stock-content` в обе команды.

### ВНИМАНИЕ: установка поверх существующего сайта

**`--replace-content` удаляет существующий контент и вложения**, после создания резервной копии БД и `wp-content`. Не обеспечивает автоматического отката и не сбрасывает все сторонние таблицы/настройки. Сайт не должен принимать параллельные изменения; перед началом подготовьте план ручного восстановления.

```bash
# Сначала проверка будущего режима замены:
bash bin/install.sh --wp-path /var/www/wp \
  --wp-cli-phar /var/www/dtpstat-wp-theme/wp-cli.phar \
  --replace-content --check

# После проверки и подготовки восстановления:
# повторить ТУ ЖЕ команду, убрав только --check.
```

Безопасная повторная установка поверх частичного импорта не предусмотрена. Каталоги резервных копий и журналов по умолчанию: `~/dtpstat-backups` и `~/dtpstat-install-logs`. Подробная процедура в [INSTALLER.md](INSTALLER.md).

## 2. Фронтенд карты

Сборку и её переменные необходимо сверять с [README фронтенда](https://github.com/dtpstat/website-frontend-mask#readme). Это отдельный проект; WP-установщик его не скачивает и не запускает.

```bash
git clone https://github.com/dtpstat/website-frontend-mask.git
cd website-frontend-mask
cp .env.example .env
# Указать нужные YANDEX_MAPS_KEY, MAPBOX_ACCESS_TOKEN и API_ORIGIN
npm install
npm run check
npm run build
```

`dist/` — статические HTML/CSS/JS; их можно отдавать через nginx или аналогичный сервер. `dist/maps-config.js` хранит настройки карт и `API_ORIGIN`, его можно менять отдельно от исходной сборки (см. документацию фронтенда). Если `API_ORIGIN` пуст, на хостинге должен работать same-origin прокси `/api` к запущенному бэкенду; без прокси API не появится.

`npm run serve` — вариант для разработки: локально раздаёт `dist/` и проксирует `/api`. Для production используйте выбранную схему хостинга и HTTPS. Если сайт WordPress открыт по HTTPS, iframe фронтенда тоже должен открываться по HTTPS.

## 3. Конфигурация WordPress: .env → PHP-константы

WordPress **не читает .env во время HTTP-запросов**. Источник конфигурации
лежит в `<repo>/.env`; PHP-константы попадают в
`WP_CONTENT_DIR/dtpstat-config.php`. Не используйте общую
`/var/www/.env` и не храните секреты в этом публичном PHP-конфиге.

**Генерация — часть install/deploy, не отдельная обязательная команда.**

- Первичная установка: `bin/install.sh --wp-path ...` проверяет и
  генерирует PHP-конфиг сам, в рамках установки.
- Только обновление темы или настроек: `bin/deploy.sh --wp-path ...`
  проверяет `.env`, генерирует PHP и переключает версию темы.
- Оба сценария поддерживают предварительную проверку `--check`,
  не изменяющую рабочий WordPress.
- `DTP_MAP_URL` — главная карта, `DTP_FRONTEND_URL` — карточки
  `/dtp/<id>/`. Оба обязательны.

Для существующего сайта, у которого `.env` уже подготовлен, запуск
`deploy` выполняется без отдельной ручной генерации конфигурации:

```bash
cd /var/www/dtpstat-wp-theme

# Только проверка:
bash bin/deploy.sh --wp-path /var/www/wp --check

# ВНИМАНИЕ: после проверки и резервной копии этот запуск
# изменит PHP-конфиг и переключит активную тему:
bash bin/deploy.sh --wp-path /var/www/wp
```

См. [DEPLOY.md](DEPLOY.md) для безопасности, схемы версий и работы с
символической ссылкой. Деплой создаёт отдельный релиз темы в
`wp-content/dtpstat-releases/` и только затем переключает ссылку
`wp-content/themes/dtpstat`. Это устраняет прежнюю ситуацию,
когда `git pull` непосредственно изменял работающий PHP-код.

Если исходники запущены из отдельного Git worktree, укажите
`--env-file /var/www/dtpstat-wp-theme/.env`: вручную переносить
конфиг в `wp-content` не требуется.

В импортируемом `content/export.xml` карта использует
`src="about:blank"`. Тема при рендеринге подставляет адрес из константы
`DTP_MAP_URL`, даже если в БД WordPress осталась старая ссылка.
Ссылки футера и контактные данные тоже берутся из сгенерированных констант.

### Необязательный старый стенд Docker Compose

Стенд `compose.yml` независим от серверного `bin/install.sh`.
Он монтирует готовый `config/dtpstat-config.php` как read-only в `wp` и
`wpcli`. Для его первоначальной подготовки допускается явно собрать
конфиг в `config/` с помощью `bin/generate-config.py`, после чего запускать
`docker compose up`. Это не процедура развёртывания обычного WordPress.

## 4. Проверить связку

```bash
WP_URL=https://wp.dtp-stat.ru
FRONT_URL=https://fe.dtp-stat.ru

# WordPress, страница и asset темы:
curl -I "$WP_URL/"
curl -I "$WP_URL/wp-content/themes/dtpstat/assets/fonts/Roboto-Regular.woff2"

# Фронтенд:
curl -I "$FRONT_URL/"
curl -I "$FRONT_URL/details/?id=1"

# Доступность API за выбранным прокси:
curl -s -o /dev/null -w '%{http_code}\n' "$FRONT_URL/api/dtp/filter_fields"
```

Также проверьте HTML главной страницы и `/dtp/1/` в браузере: правильный iframe, отсутствие блокировки mixed content, загрузку карты и запросы к API. Значение HTTP 200 само по себе не подтверждает корректную работу приложения.

## 5. Обновления и устаревшие инструменты

Для повторной выкладки **только темы** используйте [DEPLOY.md](DEPLOY.md). Экспорт из Docker-песочницы выполняется отдельно через `bin/export.sh`; он не является установщиком продакшена. `compose.yml`, `bin/wp.sh` и `bin/verify.sh` сохранены как инструменты отдельного Docker-стенда; серверные `install`/`deploy` их не вызывают. Устаревший `bin/frontend-url.sh` удалён: он не был рабочим способом обновления WordPress.
