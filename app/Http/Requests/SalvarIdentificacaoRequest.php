<?php

namespace App\Http\Requests;

use App\Rules\CpfValido;
use Illuminate\Foundation\Http\FormRequest;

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
        $obrigatoriedade = $this->input('acao') === 'avancar' ? 'required' : 'nullable';

        return [
            'acao' => ['required', 'in:avancar,salvar'],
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
        return ['acao.in' => 'Selecione uma ação válida.'];
    }
}
