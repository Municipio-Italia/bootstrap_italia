# bootstrap_italia

For local development use [docs/composer.json](docs/composer.json).

Install Drupal with the minimal profile and set `bootstrap_italia` as default:

```shell
drush site:install minimal
drush theme:install bootstrap_italia
drush config-set system.theme default bootstrap_italia
```

## Storybook with DDEV

This setup assumes the theme is installed in
`web/themes/contrib/bootstrap_italia`, as defined by `docs/composer.json`.

Copy these files into the Drupal project:

```bash
cp web/themes/contrib/bootstrap_italia/docs/storybook/config.storybook.yaml .ddev/config.storybook.yaml
cp web/themes/contrib/bootstrap_italia/docs/storybook/storybook .ddev/commands/host/storybook
cp web/themes/contrib/bootstrap_italia/docs/storybook/storybook-setup .ddev/commands/host/storybook-setup
cp web/themes/contrib/bootstrap_italia/docs/storybook/storybook-watch .ddev/commands/host/storybook-watch
```

Merge `web/themes/contrib/bootstrap_italia/docs/storybook/services.storybook.yml`
into `web/sites/default/services.yml`. If `web/sites/default/services.yml` does
not exist, create it with that content.

Make the copied DDEV command files executable:

```bash
chmod +x .ddev/commands/host/storybook .ddev/commands/host/storybook-setup .ddev/commands/host/storybook-watch
```

Run the one-time setup:

```bash
ddev start
ddev storybook-setup
```

Start Storybook:

```bash
ddev storybook --start
```

Watch component changes and regenerate local `*.stories.json` artifacts automatically:

```bash
ddev storybook-watch
```

Storybook may print `http://localhost:6006/` or `http://0.0.0.0:6006/` in the
terminal. In DDEV this is expected and can be ignored.

Open it in the browser:

```bash
ddev storybook
```

`*.stories.json` files are generated artifacts compiled from `*.stories.twig`.
They are ignored in Git and should not be edited manually.

If you are not using `ddev storybook-watch`, regenerate the JSON files manually:

```bash
ddev drush storybook:generate-all-stories --force --omit-server-url --uri="$(ddev drush status --fields=uri --format=list | tail -n 1)"
```

The Storybook server URL is provided by [`preview.js`](./.storybook/preview.js)
through `STORYBOOK_SERVER_URL` or `DDEV_PRIMARY_URL`, so generated JSON files do
not need to embed environment-specific URLs.

## Agent instructions

This theme ships with an [`AGENTS.md`](./AGENTS.md) file containing the
repository-specific instructions for AI agents and reviewers. It documents the
v3 architectural direction, SDC component contract rules, Storybook exceptions,
and review heuristics that should be followed when making or evaluating
changes.

## Licenza e provenienza

Questo repository è un fork di
[drupal/bootstrap_italia](https://git.drupalcode.org/project/bootstrap_italia)
(curato dal progetto Drupal), mantenuto da Municipio Italia per le esigenze
dei siti comunali.

- **Licenza:** GNU General Public License, versione 2 o successiva
  (`GPL-2.0-or-later`), come tutto il codice ospitato su drupal.org. Il testo
  della licenza non è nel repository: lo aggiunge drupal.org in fase di
  pacchettizzazione. Il fork resta `GPL-2.0-or-later` e non può essere
  ricondotto a un'altra licenza.
- **Upstream:** il remote `upstream` punta al repository canonico su
  Drupalcode. La sincronizzazione avviene **solo in fetch**; il push verso
  `upstream` è disabilitato per evitare invii accidentali.
- **Libreria front-end:** `italia/bootstrap-italia` (Bootstrap Italia, di
  Presidenza del Consiglio dei Ministri / Designers Italia) è una dipendenza
  esterna, non inclusa in questo repository. I relativi font e icone sono
  distribuiti con le proprie licenze (font: SIL OFL 1.1), consultabili nel
  pacchetto originale.

### Sincronizzazione con l'upstream

```bash
git fetch upstream
git rebase upstream/3.x          # sul branch di lavoro, non su 3.x
```

Il branch `3.x` è un mirror dell'upstream e non deve contenere commit locali:
serve come base pulita per proporre le modifiche a monte.
