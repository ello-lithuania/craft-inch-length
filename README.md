# Inch Length for Craft CMS

A field for sizes of tools, timber, pipes and parts. The author types the size the way it is printed on the product, `35 mm`, `3.5 cm`, `1 3/8 in` or `1-3/8"`, and Craft stores millimetres. Templates get both units.

- Entries can be sorted by the size, because the database holds a number.
- Fractions down to 1/2, 1/4, 1/8, 1/16, 1/32 or 1/64 of an inch.
- Two Twig filters work without the field.
- English and Lithuanian labels.

## Requirements

Craft CMS 5 and PHP 8.2 or newer.

## Installation

Find “Inch Length” in the Plugin Store of your control panel, or run:

```
composer config repositories.inch-length git https://github.com/ello-lithuania/craft-inch-length.git
composer require ello-lithuania/craft-inch-length
php craft plugin/install inch-length
```

## Field

Create a field of the type “Length (inches and millimetres)”. Its settings are the unit of a number typed without a unit, the smallest fraction and what the text shows.

```twig
{{ entry.width }}                  {# 34.925 mm (1 3/8 in) #}
{{ entry.width.mm }}               {# 34.925 #}
{{ entry.width.inches }}           {# 1.375 #}
{{ entry.width.fraction }}         {# 1 3/8 #}
{{ entry.width.getFraction(8) }}   {# to the nearest 1/8 #}
{% if not entry.width.isExact %}the fraction is rounded{% endif %}
```

An empty field is `null`. When a size does not have an exact fraction, the text shows `≈`: `35 mm (≈ 1 3/8 in)`. GraphQL returns millimetres, and element queries compare millimetres:

```twig
{% set wide = craft.entries.section('tools').width('> 25.4').orderBy('width').all() %}
```

## Filters

```twig
{{ 34.925|inchFraction }}            {# 1 3/8 #}
{{ 35|inchFraction(16) }}            {# 1 3/8, the nearest 1/16 #}
{{ '1 3/8 in'|toMillimetres }}       {# 34.925 #}
{{ '1 1/2'|toMillimetres('in') }}    {# 38.1 #}
```

Text that is not a length gives `null`.

## About

Maintained by [dirbtuvems.lt](https://dirbtuvems.lt/), a Lithuanian tool shop. Written with the help of AI and tested in a real Craft installation. Licence: MIT.
