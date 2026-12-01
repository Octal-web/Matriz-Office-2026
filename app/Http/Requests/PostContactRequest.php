<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PostContactRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules()
    {
        return [
            'nome'  => 'required',
            'telefone'  => 'required|celular_com_ddd|confirmed',
            'telefone_confirmation' => 'required|celular_com_ddd',
            'email'  => 'nullable|email',
            'cep' => 'required|formato_cep',
            'projeto' => 'nullable|array',
            'projeto.*' => 'string|in:Projetos,Mesa e/ou cadeiras,Poltronas de auditório,Outros itens de escritório',
            'projeto_outro' => [
                'nullable',
                Rule::requiredIf(fn() => in_array('Outros itens de escritório', (array) $this->input('projeto', []), true)),
                'string',
                'max:255',
            ],
            'expectativa_investimento' => [
                'required',
                'string',
                Rule::in([
                    'Até R$ 5.000,00',
                    'De R$ 5.000,00 a R$ 10.000,00',
                    'De R$ 10.000,00 a R$ 20.000,00',
                    'Acima de R$ 20.000,00',
                ]),
            ],
            'politica' => 'required|accepted',
            'entrada' => 'nullable',
            'posicao_formulario' => 'nullable|string',
            'newsletter' => 'nullable|boolean',

            'origem' => 'nullable|string',
            'campanha' => 'nullable|string',
            'grupo' => 'nullable|string',
            'anuncio' => 'nullable|string',
            'termo' => 'nullable|string|max:255',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'nome.required'  => 'Por favor, informe seu nome.',
            'telefone.required'  => 'Por favor, informe seu telefone.',
            'telefone.celular_com_ddd' => 'Por favor, informe um telefone válido.',
            'telefone.confirmed' => 'Os números de telefone não coincidem.',
            'telefone_confirmation.required' => 'Por favor, confirme seu número de telefone.',
            'telefone_confirmation.celular_com_ddd' => 'Por favor, confirme com um telefone válido.',
            'email.email' => 'Por favor, informe um e-mail válido.',
            'cep.required'  => 'Por favor, informe seu CEP.',
            'cep.formato_cep'  => 'Por favor, informe um CEP válido.',
            'projeto_outro.required' => 'Por favor, digite o que você procura.',
            'expectativa_investimento.required' => 'Por favor, informe quanto deseja investir.',
            'expectativa_investimento.in' => 'Por favor, selecione uma faixa de investimento válida.',
            'politica.required' => 'Para continuar, você deve concordar com os termos.',
            'politica.accepted' => 'Para continuar, você deve concordar com os termos.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => $this->filled('email') ? $this->input('email') : null,
            'origem' => $this->input('origem', $this->input('utm_source')),
            'campanha' => $this->input('campanha', $this->input('utm_campaign')),
            'grupo' => $this->input('grupo', $this->input('utm_group')),
            'anuncio' => $this->input('anuncio', $this->input('utm_content')),
            'termo' => $this->input('termo', $this->input('utm_term')),
        ]);
    }
}
