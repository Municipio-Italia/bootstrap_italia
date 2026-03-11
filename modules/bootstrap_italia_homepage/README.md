# Bootstrap Italia Homepage

## Table of contents

- Introduction
- Requirements
- Installation
- Configuration
- How it works
- Uninstallation
- Maintainers


## Introduction

Bootstrap Italia Homepage provides a dedicated front page route for the
[Bootstrap Italia](https://www.drupal.org/project/bootstrap_italia) theme.

When enabled, it registers the path `/bi-front-page` and sets it as the site
front page. The controller returns an empty markup render array: page content
is entirely managed through the theme's block layout, allowing editors to build
the homepage using blocks placed in the desired regions.

The module also disables the core `frontpage` View (if present and active) to
prevent it from conflicting with the new front page route.


## Requirements

This module requires the following:

- [Bootstrap Italia theme](https://www.drupal.org/project/bootstrap_italia)
  (the module ships inside the theme's `modules/` directory)
- Drupal core 11.4 or later


## Installation

Install as you would normally install a contributed Drupal module. The module
is bundled inside the Bootstrap Italia theme and does not require a separate
download.

Enable it with Drush:

```
drush en bootstrap_italia_homepage
```

Or navigate to **Extend** (`/admin/modules`) and enable
*Bootstrap Italia Homepage*.


## Configuration

No additional configuration is required. On installation the module
automatically:

1. Saves the current value of `system.site:page.front` to Drupal State so it
   can be restored later.
2. Sets `system.site:page.front` to `/bi-front-page`.
3. Disables the `frontpage` View (Views module) if it is currently enabled,
   recording this action in State to avoid re-enabling a view that was already
   disabled before installation.

To build the homepage content, place blocks in the desired theme regions via
**Structure → Block layout** (`/admin/structure/block`).


## How it works

The module registers a single route (`bi_front_page`) mapped to
`HomepageController::content()`, which returns an empty render array. All
visible content on the homepage is therefore provided exclusively by blocks
and the theme's layout system, with no node or view acting as the front page
content source.


## Uninstallation

Uninstalling the module reverses all changes made on installation:

1. `system.site:page.front` is restored to its original value.
2. The `frontpage` View is re-enabled **only** if it was disabled by this
   module (i.e. it will not be re-enabled if it was already disabled before
   installation).

Uninstall with Drush:

```
drush pmu bootstrap_italia_homepage
```

Or navigate to **Extend → Uninstall** (`/admin/modules/uninstall`).


## Maintainers

- [Bootstrap Italia maintainers](https://www.drupal.org/project/bootstrap_italia)
