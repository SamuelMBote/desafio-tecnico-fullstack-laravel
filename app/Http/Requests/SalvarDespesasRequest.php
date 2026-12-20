<?php

namespace App\Http\Requests;

use App\Enums\AcaoDespesas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalvarDespesasRequest extends FormRequest
{
    public function rules(): array
    {
        $avancar = $this->input('acao') === AcaoDespesas::AVANCAR->value;
        $obrigatoriedade = $avancar ? 'required' : 'nullable';

        return [
            'acao' => ['required', Rule::enum(AcaoDespesas::class)],
            'despesas' => $avancar ? ['required', 'array', 'list', 'min:1'] : ['present', 'array', 'list'],
            'despesas.*' => ['array:id,categoria_id,descricao,data_despesa,valor_centavos,numero_comprovante,observacoes'],
            'despesas.*.id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'despesas.*.categoria_id' => [$obrigatoriedade, 'integer', 'min:1'],
            'despesas.*.descricao' => [$obrigatoriedade, 'string'],
            'despesas.*.data_despesa' => [$obrigatoriedade, 'date_format:Y-m-d', 'regex:/^(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}$/'],
            'despesas.*.valor_centavos' => [$obrigatoriedade, 'integer', 'min:1', 'max:999999999999'],
            'despesas.*.numero_comprovante' => [$obrigatoriedade, 'string', 'max:255'],
            'despesas.*.observacoes' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'acao' => 'ação',
            'despesas.*.id' => 'identificador da despesa',
            'despesas.*.categoria_id' => 'categoria',
            'despesas.*.descricao' => 'descrição',
            'despesas.*.data_despesa' => 'data da despesa',
            'despesas.*.valor_centavos' => 'valor',
            'despesas.*.numero_comprovante' => 'número do comprovante',
            'despesas.*.observacoes' => 'observações',
        ];
    }

    public function messages(): array
    {
        return [
            'acao.enum' => 'Selecione uma ação válida.',
            'despesas.required' => 'Adicione pelo menos uma despesa para avançar.',
            'despesas.min' => 'Adicione pelo menos uma despesa para avançar.',
            'despesas.present' => 'Informe a relação de despesas.',
            'despesas.array' => 'Informe uma relação de despesas válida.',
            'despesas.list' => 'Informe uma relação de despesas válida.',
            'despesas.*.array' => 'Informe os dados válidos da despesa.',
            'despesas.*.id.integer' => 'Informe um identificador de despesa válido.',
            'despesas.*.id.min' => 'Informe um identificador de despesa válido.',
            'despesas.*.id.distinct' => 'Uma despesa foi informada mais de uma vez.',
            'despesas.*.categoria_id.integer' => 'Selecione uma categoria válida.',
            'despesas.*.categoria_id.min' => 'Selecione uma categoria válida.',
            'despesas.*.data_despesa.date_format' => 'Informe uma data válida.',
            'despesas.*.data_despesa.regex' => 'Informe uma data válida.',
            'despesas.*.valor_centavos.integer' => 'Informe um valor válido em centavos.',
            'despesas.*.valor_centavos.min' => 'O valor deve ser maior que zero.',
            'despesas.*.valor_centavos.max' => 'O valor deve ser de até R$ 9.999.999.999,99.',
        ];
    }
}
