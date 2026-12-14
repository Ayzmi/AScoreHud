# ConfigUpdater

Config migration helper, vendored for AScoreHud.

It checks a config version key and, when the version is outdated, keeps the old file as
`<name>_old.yml` and writes a fresh default file. It is bundled into `AScoreHud.phar` by
`build.php`; no separate library build or Poggit setup is required.

### Credits

- [Ifera](https://github.com/Ifera) (JackMD) — original ConfigUpdater.

### License

GNU General Public License v3.0. See [LICENSE](LICENSE).
