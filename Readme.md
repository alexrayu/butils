# Backend Utils

Reusable helper functions for Drupal backend code, collected in one service.
Also ships a few Twig helpers, a JSON metadata field type and a Markdown
download for log messages.

- Requires Drupal 11.3 or later. Sites on older versions use the 3.0.x releases.
- Coming from 4.x? Read [Upgrading to 5.x](#upgrading-to-5x) first.
- Install: `composer require drupal/butils`, then `drush en butils`.

## Usage

All helpers are methods of the `butils` service:

```php
$butils = \Drupal::service('butils');
$term_id = $butils->toTerm('News', 'tags');
```

In classes, inject the service. It can be autowired by its class name:

```php
use Drupal\butils\BUtils;

public function __construct(protected BUtils $butils) {}
```

Some helpers need another module: Media, Taxonomy, Views, Image, File, or the
contributed Paragraphs, Profile, Redirect and Webform modules. They are not
dependencies of butils, so enable the module before calling its helpers.

## Helpers

- [Array](#array) | [CSV](#csv) | [Current page](#current-page) |
  [Datetime](#datetime) | [Debug](#debug) | [DOM](#dom) | [Entity](#entity) |
  [Field](#field) | [File](#file) | [HTML](#html) |
  [Image style](#image-style) | [JSON:API and HTTP](#jsonapi-and-http) |
  [JSON metadata](#json-metadata) | [Media](#media) | [Menu](#menu) |
  [Paragraphs](#paragraphs) | [Redirects](#redirects) |
  [SQL query](#sql-query) | [State](#state) | [String](#string) |
  [Taxonomy](#taxonomy) | [URI](#uri) | [User](#user) |
  [Utilities](#utilities) | [Views](#views) | [XML](#xml)

### Array

- **arrayMap($paths, $data)** - Gets a value from a nested array by a path like
  `key.subkey`. With several paths, returns the first non-empty value. Returns
  `FALSE` if nothing is found.
- **arrayDiff($array1, $array2)** - Compares two arrays recursively. Returns
  changed and added keys with their new value, and removed keys with `NULL`.
- **arraySlice($data, $format)** - Slices a list with a Python-like expression:
  a range (`[0:3]`, `[1:]`, `[-2:]`, end not included) or a list of positions
  (`[0, 2]`).
- **arrayInsertAfterKey(&$array, $after_key, $new_key, $new_value)** - Inserts an
  item after a key of an associative array. Returns whether it was inserted. If
  the new key is already taken, it gets a `_` prefix.

```php
$name = $butils->arrayMap(['profile.name', 'user.name'], $data);
$butils->arrayInsertAfterKey($form, 'title', 'subtitle', $element);
```

### CSV

- **loadCsv($path, $key_id, $delimiter)** - Loads a CSV file. Returns `header`
  and `data`, where each row is keyed by the header. Rows are keyed by the
  `$key_id` column. Without it, rows are numbered and the number is added as a
  `csv_uuid` column. The delimiter is detected if not given.
- **detectCsvDelimiter($path)** - Detects the delimiter from the first line:
  `;`, `,`, tab or `|`.
- **saveCsv($path, $data, $header)** - Writes rows to a comma-separated file and
  creates the directory if needed.

```php
$csv = $butils->loadCsv('private://import/products.csv', 'sku');
$name = $csv['data']['A-100']['name'];
$butils->saveCsv('private://export/products.csv', $rows, ['sku', 'name']);
```

### Current page

- **currentEntity($type)** - Gets the main entity of the current page. Nodes and
  users are preferred if the route has several. With `$type`, returns only an
  entity of this type or `NULL`. Also available as the function
  `butils_page_entity()`.
- **currentEntities()** - Gets all entities of the current route, keyed by
  entity type.
- **currentLanguage()** - Gets the current content language.
- **currentUser()** - Gets the current user account.
- **currentRoute()** - Gets the current route match.
- **currentRequest()** - Gets the current request.
- **currentPath()** - Gets the request URI, including the query string.
- **arg($pos)** - Gets one part of the request URI by position, or all parts. A
  replacement for `arg()` of Drupal 7.
- **isFrontPage()** - Checks if this is the front page.
- **isBuilder()** - Checks if this is a Layout Builder page.

```php
$node = $butils->currentEntity('node');
$langcode = $butils->currentLanguage()->getId();
```

### Datetime

Time zones default to UTC for the source value.

- **strToStamp($string, $timezone)** - Converts a date string to a timestamp.
  Returns 0 if the date is invalid.
- **strToDate($string, $timezone)** - Converts a date string to the UTC storage
  format of datetime fields. Also takes a timestamp.
- **dateToStamp($string, $timezone, $timezone_to)** - Converts the value of a
  datetime field to a timestamp. `$timezone_to` does not change the result.
- **dateToFormat($string, $format, $timezone, $timezone_to)** - Formats the value
  of a datetime field with a date format of the site, such as `short`. Converts
  to the default time zone unless `$timezone_to` is given.

```php
$stamp = $butils->strToStamp('2026-12-16 10:00', 'Europe/Berlin');
$label = $butils->dateToFormat($node->field_date->value, 'medium');
```

### Debug

- **debugLog($channel, $message)** - Collects a message with its time. All
  messages of a request are written as one log entry of the type `debug` when
  the request ends, with the time passed between them.
- **getDebugLog()** - Gets the messages collected so far, keyed by channel.

```php
$butils->debugLog('import', 'Start');
$this->runImport();
$butils->debugLog('import', 'Done');
```

### DOM

The functions that take a `$selector` accept a `DOMDocument` or an HTML string,
and support one simple selector: any combination of a tag, classes, an ID,
`[attribute]` and `[attribute=value]`. Nested selectors like `ul a` do not work.

- **domFind($dom, $selector, $inner)** - Gets the HTML of the first match, or
  `NULL`. With `$inner`, only its contents.
- **domFindAll($dom, $selector, $inner)** - Gets the HTML of all matches.
- **domDelAll($dom, $selector)** - Removes all matches and returns the HTML.
- **domDelByClass($dom, $class)**, **domDelById($dom, $id)** - Remove elements
  from a `DOMDocument`.
- **domGetAttributes($dom)** - Gets the attributes of the first element.
- **domGetBodyHtml($dom)** - Gets the HTML of the document body.
- **domNodeInnerHtml($node)** - Gets the HTML of a node without its own tag.
- **loadHtml($html)** - Loads HTML into a `DOMDocument` with an HTML5 parser.
- **parseQuerySelector($selector)** - Splits a selector into tag and attributes.

```php
$button = $butils->domFind($html, 'a.button');
$html = $butils->domDelAll($html, 'div.advert');
```

### Entity

Loading and checking:

- **entityLoad($type, $id)** - Loads one entity, or several for an array of IDs.
- **entityQuery($type)** - Gets an entity query. Call `accessCheck()` on it.
- **entityTypeExists($type)** - Checks if an entity type exists.
- **entityExists($type, $id)** - Checks if an entity exists, without loading it.
- **toEntity($type, $values)** - Gets the first entity with these values, or
  creates and saves one.
- **deref($path, $entity)** - Gets a value by a path through fields and
  references, like `field_author.0.field_city`. A path that ends with a
  reference returns the title or name of the entity. Works with webform
  submissions too.

Rendering:

- **getViewModes($entity_type, $bundle, $labels_only)** - Gets the view modes of
  an entity type or bundle.
- **entityBuild($entity, $view_mode)** - Gets the render array of an entity.
- **entityRender($entity, $view_mode)** - Renders an entity to HTML.
- **entityCountWords($entity, $view_mode)** - Counts the words of a rendered
  entity.

Mapping values to fields, for example in an import. These functions do not save
the entity. An empty value empties the field, and 0 counts as empty. All but
`mapKeyValues()` return `FALSE` if the entity does not have the field.

- **mapString($entity, $field_name, $value, $input_format)** - Sets a text. Give
  a text format for formatted text fields.
- **mapValue($entity, $field_name, $value)** - Sets any value.
- **mapBool($entity, $field_name, $value)** - Sets a boolean.
- **mapNum($entity, $field_name, $value)** - Sets a number.
- **mapTerm($entity, $field_name, $vid, $value, $langcode)** - Sets terms by
  name and creates missing ones. A nested array is a term hierarchy.
- **mapKeyValues($entity, $field_name, $keys, $values)** - Sets a field that
  stores `key` and `value` pairs.

```php
$node = $butils->toEntity('node', ['type' => 'product', 'title' => 'A-100']);
$butils->mapString($node, 'body', $html, 'basic_html');
$butils->mapTerm($node, 'field_tags', 'tags', ['News', 'Press']);
$node->save();

$city = $butils->deref('field_author.0.field_city', $node);
```

### Field

- **getFieldDefinitions($entity_type, $bundle)** - Gets the fields of a bundle,
  with details such as label, type, widget and reference target.
- **bundleHasField($field_name, $entity_type, $bundle)** - Checks if a bundle has
  a field.
- **viewField($entity, $field_name, $options)** - Gets the render array of a
  field without its label. Options: `display` (view mode) and `multiple` (set to
  `FALSE` for the first item only).
- **renderField($entity, $field_name, $options)** - Renders a field. Text is
  returned without tags unless the option `full_html` is set.
- **emptyField($entity, $field_name, $save)** - Removes all values of a field.
  Saves the entity unless `$save` is `FALSE`.
- **fieldRemoveReferenceRevision($parent, $field_name, $target_id)** - Removes an
  entity from a reference field or a reference revisions field (Paragraphs), and
  saves the parent. Returns the number of remaining items.
- **fieldRemoveRerence($parent, $field_name, $target_id)** - Does the same.

Two functions work on the database directly, for speed-critical code only:

- **getFieldValueByIds($entity_id, $field_name, $entity_type, $delta)** - Gets a
  single field value without loading the entity.
- **emptyFieldDb($entity_id, $field_name, $entity_type)** - Deletes the field
  values of one or more entities. Does not clear caches.

```php
$teaser = $butils->renderField($node, 'body', ['display' => 'teaser']);
```

### File

- **fileRelativeUrl($file)**, **fileAbsoluteUrl($file)** - Get the URL of a file
  entity.
- **uriToRelative($uri)**, **uriToAbsolute($uri)** - Get the URL of a file URI
  like `public://image.jpg`.
- **fileRealPath($uri)** - Gets the path in the file system.
- **fileUrlImageStyle($file, $image_style_name)** - Gets the image style URL of a
  file entity or file ID.
- **findFilesRecurive($paths, $extensions, $start)** - Finds files by extension
  in folders and subfolders. With `$start`, skips everything before that file.

```php
$files = $butils->findFilesRecurive(['/data/import'], ['jpg', 'png']);
```

### HTML

- **cleanHtml($html)** - Removes comments, invalid characters, repeated line
  breaks and repeated spaces.
- **htmlToText($html)** - Converts HTML to plain text and keeps the structure
  where possible.
- **truncateHtml($html, $type, $limit, $ellipsis, $count_html)** - Truncates
  HTML and keeps it valid. `$type` (`chars` or `words`) only applies when
  `$count_html` is `FALSE`. Otherwise the limit is in characters, tags included.
- **stripTags($html, $tags)** - Removes the listed tags and keeps their contents.
  Pass the tags as an array, or separated by commas.
- **stripEmptyTags($html, $tags)** - Removes the listed tags if they are empty.
- **stripLinks($html)** - Removes links and keeps their text.
- **replaceTag($html, $tag, $replacement_tag)** - Replaces a tag with another.
  Its attributes are lost.
- **countWords($html)** - Counts the words of HTML or plain text.

```php
$intro = $butils->truncateHtml($html, 'words', 30, TRUE, FALSE);
$html = $butils->stripTags($html, ['span', 'font']);
```

### Image style

- **imageStyleUrl($image_uri, $id, $type)** - Gets the URL of an image in an
  image style, or its URI with the type `uri`.
- **flushImageStyle($id)** - Deletes all derivatives of an image style.
- **flushAllImageStyles()** - Deletes all derivatives of all image styles.
- **flushFileImageStyle($file, $id)** - Deletes the derivative of one file in an
  image style.
- **flushFileAllImageStyles($file)** - Deletes all derivatives of one file.
- **rebuildImageStyles($file, $styles)** - Creates the derivatives of a file in
  the given image styles, or in all of them.

### JSON:API and HTTP

- **jsonApiQuery($url, $params, $timeout)** - Requests a JSON:API URL and returns
  its `data`, or an empty array on failure. `$params` are filters, and their
  values are URL-encoded for you.
- **httpGet($url, $timeout)** - Sends a GET request. Returns `code` and `text`.

```php
$items = $butils->jsonApiQuery('https://example.com/jsonapi/node/article', [
  'status' => 1,
]);
```

### JSON metadata

Stores any data on an entity in a field of the type
[JSON Metadata](#json-metadata-field). The field name defaults to
`field_json_metadata`.

- **getEntityMeta($entity, $field_name)** - Gets all metadata as an array.
- **getEntityMetaItem($entity, $key, $field_name)** - Gets one value.
- **setEntityMeta($entity, $meta, $field_name, $save)** - Replaces all metadata.
- **setEntityMetaItem($entity, $key, $value, $field_name, $save)** - Sets one
  value and keeps the others.

The setters save the entity unless `$save` is `FALSE`. They keep its changed
date, and mark it as syncing so that no new revision is created.

```php
$butils->setEntityMetaItem($node, 'import_id', 'A-100');
$import_id = $butils->getEntityMetaItem($node, 'import_id');
```

### Media

- **mediaFile($media)** - Gets the file of a media entity or media ID.
- **mediaFileUrl($media, $absolute)** - Gets the file URL of a media entity.
- **mediaFileUrlImageStyle($media, $image_style_name)** - Gets the image style
  URL of a media entity or media ID.
- **mediaMetadata($media)** - Gets all metadata that the media source provides.
- **mediaByFid($field_name, $fid)** - Finds media IDs by file ID. `$field_name`
  is the source field, like `field_media_image`.
- **mediaByUri($uri, $field_name)** - Finds media IDs by file URI.

```php
$url = $butils->mediaFileUrlImageStyle($media, 'large');
$ids = $butils->mediaByUri('public://logo.png', 'field_media_image');
```

### Menu

- **menuTreeLinks($menu_name)** - Gets the links of a menu as an array with
  `href`, `label` and `children`. Two levels deep.
- **menuTree($menu_name)** - Gets the enabled menu links that the user may access.
- **menuBuild($menu_name)** - Gets the render array of a menu.

### Paragraphs

- **deleteParagraphsRecurively($field_values)** - Deletes paragraphs and all
  paragraphs nested in them.
- **paragraphParentNode($entity)** - Gets the node of a paragraph, however deep it
  is nested.

```php
$butils->deleteParagraphsRecurively($node->get('field_content')->getValue());
```

### Redirects

- **redirectToEntity($path, $entity)** - Creates a 301 redirect from a path to an
  entity, unless there already is a redirect for that path and language.

### SQL query

- **sqlQueryToString($query)** - Gets a query as SQL with its values filled in.
  For debugging only: the values are not escaped.

### State

- **getState($key)**, **setState($key, $value)**, **delState($key)** - Get, set
  and delete a State API value.

### String

- **cleanString($string)** - Removes invalid characters and repeated line breaks.
- **inStr($needle, $haystack)** - Checks if any of the needles is in any of the
  haystacks. Ignores case.
- **validateEmail($email)** - Validates an email address and requires a top-level
  domain, so `user@localhost` is invalid.

### Taxonomy

- **toTerm($name, $vid, $langcode)** - Gets the ID of a term by name, and creates
  the term if it is missing.
- **toTerms($names, $vid, $langcode)** - The same for several names.
- **toHierarchicalTerms($parts, $vid, $langcode)** - The same for a hierarchy,
  from the top term down. Returns the ID of the last term. If a term with the
  last name exists anywhere in the vocabulary, that one is returned.
- **getTermsList($vocabulary, $show_hierarchy)** - Gets all terms as ID and name,
  for example for select options. Can indent child terms with dashes.
- **termsTree($vid, $parent, $max_depth, $load_entities)** - Gets the term tree of
  a vocabulary.
- **termsByName($name, $vid)** - Loads terms by name.
- **getTermChildren($term, $depth, $load_entities)** - Gets the terms below a term.
- **getTermParent($tid)** - Gets the ID of the parent term.
- **getTermYoungerSiblings($tid)** - Gets the IDs of terms with the same parent
  and a lower weight. Not for top-level terms.

```php
$tid = $butils->toHierarchicalTerms(['Europe', 'Germany', 'Stuttgart'], 'places');
$options = $butils->getTermsList('places', TRUE);
```

### URI

- **uriToString($uri, $options)** - Converts a Drupal URI like `entity:node/1` or
  `internal:/contact` to a URL. Useful for link fields.

### User

- **userAccessRoles($account, $rids)** - Checks if a user has one of the roles.
  Always `TRUE` for the `administrator` role and for user 1.
- **isAdmin($account)** - Checks if a user, by default the current one, has the
  `administrator` role or is user 1.
- **getProfile($uid, $type)** - Gets a profile of a user (Profile module).
- **composeUsername($first_name, $last_name)** - Creates an unused user name like
  `jane.doe` or `jane.doe.1`.

```php
if ($butils->userAccessRoles($account, ['editor'])) {
  // Administrators and editors.
}
```

### Utilities

- **formatBytes($bytes, $precision)** - Formats a size, like `1.5 KB`.

### Views

- **viewsExposedForm($view_name, $display_name)** - Gets the exposed form of a
  view, to place it anywhere.

### XML

- **loadXmlFile($path)** - Loads an XML file into an array.
- **mapXmlValues($path, $data, $options)** - Gets values from loaded XML by a path
  like `item.name`, whether the file has one `item` or several. Options: `trim`
  and `force_array`, both on by default.
- **cleanXml($xml)** - Replaces Windows-specific characters.

## Twig

- **entityBuild(entity, view_mode)** - Function. Renders an entity in a view mode.
- **uriToString** - Filter. Converts a Drupal URI to a URL.
- **not_empty** - Filter. Returns `TRUE` if the value is not empty. An array that
  only has empty items counts as empty.
- **empty** - Filter. Deprecated since 5.1.0, use `not_empty`. Despite its name,
  it also returns `TRUE` if the value is **not** empty.

```twig
{{ entityBuild(node, 'teaser') }}
<a href="{{ node.field_link.uri|uriToString }}">{{ 'More'|t }}</a>
{% if items|not_empty %}There are items.{% endif %}
```

## Hooks

- **hook_node_save($node)** - Invoked after a node was created or updated. Replaces
  separate insert and update hooks.

```php
function mymodule_node_save(NodeInterface $node) {
  // Runs for new and for updated nodes.
}
```

## JSON metadata field

The field type **JSON Metadata** stores JSON on an entity. Name the field
`field_json_metadata` to use the [helpers](#json-metadata) without a field name.

There are two widgets: a text area to edit the JSON, and a preview that only
shows it. The formatter prints the JSON as code.

## Watchdog entry download

The details page of a log message (`/admin/reports/dblog/event/{id}`) has a
download icon in the top right corner. It saves the entry as a Markdown file
with all its fields, placeholders and the backtrace. Requires the Database
Logging module and the "View site reports" permission.

The file is not masked: it contains the IP address, the user name and full URLs
of the entry. Check it before sharing it.

## Upgrading to 5.x

Version 5 fixes helpers that returned wrong results. Search your code for these
calls and check that it does not work around the old result:

| Call | Before | Now |
|---|---|---|
| `arraySlice()` with `[1:]` or `[:]` | Left out the last item | Includes it |
| `arraySlice()` with negative positions | One position off | Counts from the end |
| `cleanXml()` | Swapped en and em dashes | Correct dashes |
| `currentEntity($type)` | Later calls got the result of the first call, whatever the type | Respects `$type` on every call |
| `deref()` ending in a reference | Empty string | Title or name of the entity |
| `domDelByClass()`, `domDelById()` | Removed partial matches too | Whole names only |
| `domFind()`, `domFindAll()`, `domDelAll()` with `a.btn[href="/x"]` | Only the last part counted | All parts have to match |
| The same with `[href]` | Matched elements without the attribute | Matches elements with it |
| `fieldRemoveRerence()` | Did not remove the target | Removes it |
| `getFieldDefinitions()`, base fields | Label as the description, label as an object | Real description, label as a string |
| `jsonApiQuery()` | Filter values sent as they are | URL-encodes them: remove your own encoding |
| `mapXmlValues()`, repeated elements | Values not trimmed | Trimmed, unless `trim` is `FALSE` |
| `stripTags()` with `'a, p'` | Only removed the first tag | Removes all of them |
| `strToDate()` with a timestamp | Off by the time zone of the site, unless it was passed | Correct UTC |
| `userAccessRoles()`, `isAdmin()` | `FALSE` for user 1 as an ID or a loaded user without the administrator role | `TRUE` |

Classes that extend the JSON metadata formatter or widgets have to add the
return type `array` to `viewElements()` and `formElement()`.

## Tests

Run the tests with PHPUnit from a Drupal code base that has butils in
`modules/custom`:

```
vendor/bin/phpunit -c core/phpunit.xml.dist modules/custom/butils/tests
```

The tests for Paragraphs, Redirect and Profile are skipped if these modules are
not in the code base.
