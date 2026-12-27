# MakeExtras

Module for Evolution CMS that turns elements of a site into an installable extra: select templates, TVs, chunks, snippets, plugins and modules, add their files from `assets/`, and get a `.zip` ready for Extras, MyExtras or the Evolution installer.

The counterpart of [MyExtras](https://github.com/Nicola1971/MyExtras): MakeExtras creates the extras, MyExtras installs them.

**more info and instructions:** https://www.tattoocms.it/extras/modules/makeextras.html

## Requirements

- Evolution CMS 1.4.x, 3.x or 3.5.x
- PHP 7.4 or later (PHP 8.x supported)
- PHP `ZipArchive` extension

## Installation

Install the zip with the Extras module (or MyExtras).

## Features

- **Selection**: everything, by type, by category or single elements, with a filter by name and description. Categories open and close as in Manage Elements.
- **Installer files**: one `.tpl` per element in `install/assets/{templates,tvs,chunks,snippets,plugins,modules}`, with category, properties in the classic format (`&key=Label;type;value`), plugin events and disabled state, module guid, shared parameters and icon, TV settings and template assignments.
- **Files of assets/**: the folders used by the selected elements (paths like `assets/snippets/name/` in their code) are found and checked automatically; a tree of `assets/` adds or removes folders and single files.
- **Options**: date and time in the archive name, properties with their default values (for extras to distribute), TVs without template assignments.
- **Archives tab**: list of the created archives, sortable, with download and delete.
- **Warnings** after each archive: TVs assigned to templates not included, disabled elements the installer will enable, snippets the installer would cut, empty elements, unused text in the output widget parameters of the TVs, chunks used by the TVs and not included.
- Light and dark manager themes, CSRF token on Evo 3.5, English and Italian.

## Archive structure

```
extra-name.zip
└── extra-name/
    ├── assets/...                 files of assets/ chosen in the module
    └── install/assets/
        ├── templates/*.tpl
        ├── tvs/*.tpl
        ├── chunks/*.tpl
        ├── snippets/*.tpl
        ├── plugins/*.tpl
        └── modules/*.tpl
```

One root folder, like the archives downloaded from GitHub: Extras installs the content of that folder.

## Configuration

Module Configuration tab:

- `archive_dir`: archives folder, relative to the site root or absolute path (default `_makeextras_archives/`). A folder used only by MakeExtras is protected with `.htaccess`.

## Notes

- The cache, the archives folder, `.git`, `.svn`, `node_modules` and symbolic links are never added. At most 5000 files of `assets/` per archive.
- Shared folders (`assets/lib`, `js`, `images`, `files`, `media`...) are never proposed automatically: add them from the tree when needed. A path built in the code (for example `'assets/modules/' . $name`) cannot be found.
- Elements stored in Evo 3 packages (`core/custom/packages`) are not exported: MakeExtras reads the elements of the database.
- Based on MakeInstall by Keith Penton and Nicola Lambathakis.

## License

GPL
