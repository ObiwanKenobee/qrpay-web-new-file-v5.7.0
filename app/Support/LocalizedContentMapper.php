<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Builds the language-specific validation rules and payload used by legacy
 * admin section forms.
 *
 * This class deliberately does not execute validation or create HTTP
 * responses. Those remain in the controller so its existing redirect and
 * modal behavior is unchanged.
 */
final class LocalizedContentMapper
{
    /**
     * @param array<string, mixed> $input
     * @param iterable<array|\ArrayAccess> $languages
     * @param array<string, string> $basicFieldNames
     *
     * @return array{
     *     validation_rules: array<string, string>,
     *     language_wise_data: array<string, array<string, mixed>>
     * }
     */
    public static function map(
        array $input,
        iterable $languages,
        string $currentLocale,
        array $basicFieldNames
    ): array {
        $validationRules = [];
        $languageWiseData = [];

        foreach ($input as $inputName => $inputValue) {
            foreach ($languages as $language) {
                $inputNameParts = explode('_', (string) $inputName);
                $inputLanguageCode = array_shift($inputNameParts);
                $fieldName = implode('_', $inputNameParts);

                if ($inputLanguageCode == $language['code']) {
                    if (array_key_exists($fieldName, $basicFieldNames)) {
                        $languageCode = $language['code'];

                        if ($currentLocale == $languageCode) {
                            $validationRules[$inputName] = $basicFieldNames[$fieldName];
                        } else {
                            // Preserve the legacy replacement semantics exactly.
                            $validationRules[$inputName] = str_replace(
                                'required',
                                'nullable',
                                $basicFieldNames[$fieldName]
                            );
                        }

                        $languageWiseData[$languageCode][$fieldName] = $inputValue;
                    }

                    break;
                }
            }
        }

        return [
            'validation_rules' => $validationRules,
            'language_wise_data' => $languageWiseData,
        ];
    }
}
