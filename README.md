# Core of vocative plugins for Mautic

Everything a Mautic plugin converting a first name to its vocative needs, except the language itself. It is not a plugin,
install one of these instead:
- [Czech vocative](https://github.com/granam/mautic-czech-vocative), which uses this core since version 5.1
- [Greek vocative](https://github.com/granam/mautic-greek-vocative)
- [Latvian vocative](https://github.com/granam/mautic-latvian-vocative)
- [Lithuanian vocative](https://github.com/granam/mautic-lithuanian-vocative)
- [Polish vocative](https://github.com/granam/mautic-polish-vocative)
- [Serbian vocative](https://github.com/granam/mautic-serbian-vocative)
- [Ukrainian vocative](https://github.com/granam/mautic-ukrainian-vocative)

# A new language
Each language is a plugin in its own repository, start from a copy of the Polish one.
1. Implement `Language` by the best source of vocatives you can find: what the vocative of a name is and what gender it has.
2. Register it by `VocativeServices::register()` in `Config/services.php` with the code of the language by ISO 639-1.
3. Set `BUNDLE` and `CORE_VERSION` in `Makefile`. Copy the source of vocatives into the plugin by `library::`, as a plugin
installed from a zip has no Composer dependencies.
4. Run `make library`. It copies `src` into `Core` of the plugin and changes its namespace, so every plugin can have
another version of the core.
5. Fill `e2e/expected.php` and run `make ci`.

# Versions
- The major version of a plugin is the oldest major version of Mautic it supports, the same in every language: 5 is for
Mautic 5.2 and newer. So the first version of a new language is for example 5.0.0.
- It is raised only in all the plugins together, so a breaking change waits for that.
- Minor and patch versions of each plugin are its own.
- The core has its own versions, nobody installs it and every plugin contains a copy.

# What the plugins share
More plugins in one Mautic do not know each other's classes, yet they have to agree which of them answers for a shortcode.
**Do not change this without a new major version of every plugin**:
- each plugin tags its language service by `granam.vocative.language` with the code of the language in `language`
- the main language is chosen in this order, the first one with an installed plugin wins:
    1. the Mautic setting `vocative_main_language`
    2. the Mautic setting `locale`, without its country
    3. Czech
    4. the first one by its code
- `[name|vocative]` belongs to the plugin of the main language, `[name|vocative_pl]` and `[name|vocative(lang=pl)]` to the
plugin of that language. A language without a plugin belongs to the main one, which leaves the name as it is
- if the language is given by a token, `lang={contactfield=preferred_locale}`, then in an email for a whole batch the first
plugin replaces the shortcode by `{vocative=<hash>}`. Until the plugin of that language comes, the value of that token is the
shortcode with the name and the language filled in
- the setting is in the form `vocativeconfig` of the configuration, so there is only one for all the plugins

# Translations
`Translations` has the texts of the *Vocative* tab of the configuration in every language of
[Mautic's language packs](https://language-packs.mautic.com/manifest.json), and in Latvian as `lv_LV`, which has no pack
and so shows only in a Mautic with its own Latvian translation. Except Czech, English and Polish they are machine
translations, with the words Mautic's own packs use for a plugin and for the default language. A correction is welcome,
as an issue or a pull request. It needs a new version of every plugin, as the plugin loaded last wins.

# Development
You need only Docker, git and `make`. `make ci` runs unit tests and PHPStan on the lowest and highest supported versions.

The plugins use also `tools` from here for their tests and zip. To try a change of the core in a plugin, run in it for
example `make library e2e CORE_DIR=../mautic-vocative-core`.
