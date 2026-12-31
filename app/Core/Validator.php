<?php

namespace App\Core;

/**
 * Validation centralisée des données de formulaire.
 *
 * Règles supportées :
 *  - required    : champ obligatoire (null / '' / [] vide → erreur)
 *  - email       : adresse email valide (filter_var)
 *  - min:N       : longueur minimale (string ou numérique)
 *  - max:N       : longueur maximale (string)
 *  - regex:patt  : correspondance regex (ex. telephone)
 *  - confirmed:X : égalité avec le champ X (ex. password_confirm)
 *
 * Usage :
 *   $v = new Validator();
 *   $v->validate($data, ['email' => ['required', 'email'], 'password' => ['required', 'min:8']]);
 *   if ($v->fails()) { ... $v->errors() ... }
 */
class Validator
{
    private array $errors = [];

    public function errors(): array
    {
        return $this->errors;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * @param array $data  Données à valider (clés = noms de champs)
     * @param array $rules Règles par champ : ['champ' => ['required', 'email', ...]]
     */
    public function validate(array $data, array $rules): void
    {
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            foreach ((array) $fieldRules as $rule) {
                $this->applyRule($field, $value, $data, $rule);
            }
        }
    }

    private function applyRule(string $field, $value, array $data, string $rule): void
    {
        if ($rule === 'required') {
            if ($value === null || $value === '' || (is_array($value) && $value === [])) {
                $this->errors[$field][] = 'Le champ "' . $field . '" est obligatoire.';
            }
            return;
        }

        // Une erreur `required` sur le même champ rend les règles suivantes
        // inutiles (évite les messages redondants).
        if (isset($this->errors[$field])) {
            return;
        }

        if ($rule === 'email' && $value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = 'Adresse email invalide.';
            return;
        }

        if (str_starts_with($rule, 'min:')) {
            $min = (int) substr($rule, 4);
            $len = is_numeric($value) ? (float) $value : mb_strlen((string) $value);
            if ($len < $min) {
                $this->errors[$field][] = 'Le champ "' . $field . '" doit contenir au moins ' . $min . ' caractères.';
            }
            return;
        }

        if (str_starts_with($rule, 'max:')) {
            $max = (int) substr($rule, 4);
            $len = mb_strlen((string) $value);
            if ($len > $max) {
                $this->errors[$field][] = 'Le champ "' . $field . '" est trop long (' . $max . ' caractères maximum).';
            }
            return;
        }

        if (str_starts_with($rule, 'regex:')) {
            $pattern = substr($rule, 6);
            if ($value !== null && $value !== '' && !preg_match($pattern, (string) $value)) {
                $this->errors[$field][] = 'Le format du champ "' . $field . '" est invalide.';
            }
            return;
        }

        if (str_starts_with($rule, 'confirmed:')) {
            $other = substr($rule, 11);
            if ($value !== null && $value !== '' && ($data[$other] ?? null) !== $value) {
                $this->errors[$field][] = 'La confirmation ne correspond pas au champ "' . $other . '".';
            }
            return;
        }
    }
}
