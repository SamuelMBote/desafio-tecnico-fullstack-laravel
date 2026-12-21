<?php

namespace App\Http\Requests;

use App\Enums\SituacaoSolicitacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ListarSolicitacoesRequest extends FormRequest
{
    protected $redirectRoute = 'dashboard';

    protected function prepareForValidation(): void
    {
        if ($this->input('situacao') === 'todas') {
            $this->merge(['situacao' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'situacao' => ['nullable', Rule::enum(SituacaoSolicitacao::class)],
            'inicio' => ['nullable', 'date_format:Y-m-d', 'regex:/^(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}$/'],
            'fim' => ['nullable', 'date_format:Y-m-d', 'regex:/^(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}$/'],
            'pagina' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $validator->errors()->hasAny(['inicio', 'fim'])
                    && $this->filled(['inicio', 'fim'])
                    && $this->input('fim') < $this->input('inicio')) {
                    $validator->errors()->add('fim', 'A data final deve ser igual ou posterior à data inicial.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'situacao.enum' => 'Selecione uma situação válida.',
            'inicio.date_format' => 'Informe uma data inicial válida.',
            'inicio.regex' => 'Informe uma data inicial válida.',
            'fim.date_format' => 'Informe uma data final válida.',
            'fim.regex' => 'Informe uma data final válida.',
            'pagina.*' => 'Informe uma página válida.',
        ];
    }
}
