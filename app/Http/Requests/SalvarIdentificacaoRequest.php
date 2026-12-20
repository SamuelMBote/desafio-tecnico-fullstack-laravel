<?php

namespace App\Http\Requests;

use App\Enums\AcaoIdentificacao;
use App\Rules\CpfValido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalvarIdentificacaoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $cpf = $this->input('cpf');

        if (is_string($cpf) && preg_match('/^[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2}$/D', $cpf)) {
            $this->merge(['cpf' => str_replace(['.', '-'], '', $cpf)]);
        }
    }

    public function rules(): array
    {
        $obrigatoriedade = in_array($this->input('acao'), [
            AcaoIdentificacao::AVANCAR->value,
            AcaoIdentificacao::REVISAR->value,
        ], true) ? 'required' : 'nullable';

        return [
            'acao' => ['required', Rule::enum(AcaoIdentificacao::class)],
            'nome_solicitante' => [$obrigatoriedade, 'string', 'max:255'],
            'cpf' => [$obrigatoriedade, 'bail', new CpfValido],
            'email' => [$obrigatoriedade, 'string', 'email', 'max:255'],
            'departamento' => [$obrigatoriedade, 'string', 'max:255'],
            'justificativa' => [$obrigatoriedade, 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nome_solicitante' => 'nome do solicitante',
            'cpf' => 'CPF',
            'email' => 'e-mail',
            'departamento' => 'departamento',
            'justificativa' => 'justificativa',
        ];
    }

    public function messages(): array
    {
        return ['acao.enum' => 'Selecione uma ação válida.'];
    }
}
