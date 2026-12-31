<?php

namespace ello\craftinchlength;

use Craft;
use craft\base\ElementInterface;
use craft\base\Field;
use craft\base\InlineEditableFieldInterface;
use craft\base\SortableFieldInterface;
use craft\helpers\Html;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use yii\db\Schema;

/**
 * A text input that reads "35 mm", "3.5 cm" or "1 3/8 in" and stores millimetres.
 */
class LengthField extends Field implements InlineEditableFieldInterface, SortableFieldInterface
{
    public const UNITS = ['mm', 'cm', 'm', 'in'];
    public const DENOMINATORS = [2, 4, 8, 16, 32, 64];
    public const DISPLAYS = ['both', 'mm', 'in'];

    /** Unit of a value that has none. */
    public string $unit = 'mm';
    public int $denominator = 64;
    public string $display = 'both';

    public static function displayName(): string
    {
        return Craft::t('inch-length', 'Length (inches and millimetres)');
    }

    public static function icon(): string
    {
        return 'ruler';
    }

    public static function phpType(): string
    {
        return sprintf('\\%s|null', LengthValue::class);
    }

    public static function dbType(): string
    {
        return Schema::TYPE_DOUBLE;
    }

    protected function defineRules(): array
    {
        return array_merge(parent::defineRules(), [
            [['unit'], 'in', 'range' => self::UNITS],
            [['denominator'], 'in', 'range' => self::DENOMINATORS],
            [['display'], 'in', 'range' => self::DISPLAYS],
        ]);
    }

    public function getSettingsHtml(): ?string
    {
        return $this->renderSettings(false);
    }

    public function getReadOnlySettingsHtml(): ?string
    {
        return $this->renderSettings(true);
    }

    private function renderSettings(bool $readOnly): string
    {
        return Craft::$app->getView()->renderTemplate('inch-length/field-settings.twig', [
            'field' => $this,
            'readOnly' => $readOnly,
        ]);
    }

    /** Numbers are millimetres here: this is what the database holds. */
    public function normalizeValue(mixed $value, ?ElementInterface $element): mixed
    {
        return $this->read(is_string($value) && is_numeric($value) ? (float)$value : $value, 'mm');
    }

    /** What the author typed: a number without a unit has the unit of the field. */
    public function normalizeValueFromRequest(mixed $value, ?ElementInterface $element): mixed
    {
        return $this->read($value, $this->unit);
    }

    private function read(mixed $value, string $unit): mixed
    {
        if ($value instanceof LengthValue) {
            $value = $value->mm;
            $unit = 'mm';
        }
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }
        $mm = Length::parse($value, $unit);
        if ($mm === null) {
            // Text that is not a length stays as it is, so that the author can correct it.
            return is_scalar($value) ? (string)$value : null;
        }

        return new LengthValue($mm, $this->denominator, $this->display);
    }

    public function serializeValue(mixed $value, ?ElementInterface $element): mixed
    {
        return $value instanceof LengthValue ? $value->mm : null;
    }

    public function getElementValidationRules(): array
    {
        return [
            [
                function(ElementInterface $element): void {
                    if (is_string($element->getFieldValue($this->handle))) {
                        $element->addError(
                            "field:$this->handle",
                            Craft::t('inch-length', 'Enter a length such as 35 mm, 3.5 cm or 1 3/8 in.')
                        );
                    }
                },
            ],
        ];
    }

    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        return Craft::$app->getView()->renderTemplate('_includes/forms/text.twig', [
            'id' => $this->getInputId(),
            'describedBy' => $this->describedBy,
            'name' => $this->handle,
            'value' => $value instanceof LengthValue ? $value->toInput($this->unit) : $value,
            'placeholder' => $this->unit === 'in' ? '1 3/8 in' : '35 ' . $this->unit,
            'size' => 20,
        ]);
    }

    public function getStaticHtml(mixed $value, ElementInterface $element): string
    {
        return Html::encode((string)$value);
    }

    public function getPreviewHtml(mixed $value, ElementInterface $element): string
    {
        return $value instanceof LengthValue ? Html::encode((string)$value) : '';
    }

    /** GraphQL returns millimetres. */
    public function getContentGqlType(): Type|array
    {
        return [
            'name' => $this->handle,
            'type' => Type::float(),
            'resolve' => static function(ElementInterface $source, array $arguments, mixed $context, ResolveInfo $info): ?float {
                $value = $source->getFieldValue($info->fieldName);

                return $value instanceof LengthValue ? $value->mm : null;
            },
        ];
    }
}
