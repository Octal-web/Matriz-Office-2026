import React from 'react';
import Select from 'react-select';
import { InputMask } from '@react-input/mask';

const projectOptions = [
    { value: 'Projetos', label: 'Projetos' },
    { value: 'Mesa e/ou cadeiras', label: 'Mesa e/ou cadeiras' },
    { value: 'Poltronas de auditório', label: 'Poltronas de auditório' },
    { value: 'Outros itens de escritório', label: 'Outros itens de escritório' },
];

const investmentOptions = [
    { value: 'Até R$ 5.000,00', label: 'Até R$ 5.000,00' },
    { value: 'De R$ 5.000,00 a R$ 10.000,00', label: 'De R$ 5.000,00 a R$ 10.000,00' },
    { value: 'De R$ 10.000,00 a R$ 20.000,00', label: 'De R$ 10.000,00 a R$ 20.000,00' },
    { value: 'Acima de R$ 20.000,00', label: 'Acima de R$ 20.000,00' },
];

const selectStyles = {
    control: (base, state) => ({
        ...base,
        minHeight: '40px',
        borderRadius: '20px',
        borderColor: state.isFocused ? '#E0D3A8' : '#d4d4d4',
        boxShadow: 'none',
        paddingLeft: '12px',
        fontSize: '14px',
        '&:hover': { borderColor: state.isFocused ? '#E0D3A8' : '#d4d4d4' },
    }),
    valueContainer: (base) => ({ ...base, paddingTop: '4px', paddingBottom: '4px' }),
    multiValue: (base) => ({ ...base, letterSpacing: '-0.5px', borderRadius: '9999px' }),
    menu: (base) => ({ ...base, zIndex: 20, fontSize: '14px' }),
};

const selectComponents = {
    IndicatorSeparator: () => null,
};

const selectClassNames = {
    input: () => '[&_input]:!border-0 [&_input]:!outline-none [&_input]:!ring-0 [&_input]:!shadow-none',
};

export const ContactProjectFields = ({ data, setData, clearErrors, errors, inputClassName, fieldPrefix, ErrorMessage }) => {
    const selectedProjects = projectOptions.filter(({ value }) => data.projeto.includes(value));
    const selectedInvestment = investmentOptions.find(({ value }) => value === data.expectativa_investimento) || null;
    const hasOther = data.projeto.includes('Outros itens de escritório');
    const confirmationMask = data.telefone_confirmation.replace(/\D/g, '').length >= 10
        ? '(__) _____-____'
        : '(__) ____-____';

    return (
        <>
            <div>
                <label htmlFor={`${fieldPrefix}-telefone-confirmation`} className="sr-only">Confirme seu número de telefone</label>
                <InputMask
                    id={`${fieldPrefix}-telefone-confirmation`}
                    type="tel"
                    name="telefone_confirmation"
                    mask={confirmationMask}
                    replacement={{ _: /\d/ }}
                    value={data.telefone_confirmation}
                    onChange={(event) => {
                        setData('telefone_confirmation', event.target.value);
                        clearErrors('telefone_confirmation', 'telefone');
                    }}
                    placeholder="Confirme seu número de telefone"
                    autoComplete="tel"
                    aria-invalid={Boolean(errors.telefone_confirmation)}
                    className={inputClassName}
                />
                <ErrorMessage errors={errors} field="telefone_confirmation" />
            </div>

            <div>
                <label htmlFor={`${fieldPrefix}-projeto`} className="sr-only">O que você está procurando?</label>
                <Select
                    inputId={`${fieldPrefix}-projeto`}
                    isMulti
                    options={projectOptions}
                    value={selectedProjects}
                    onChange={(options) => {
                        const values = options.map(({ value }) => value);
                        setData((current) => ({ ...current, projeto: values, projeto_outro: values.includes('Outros itens de escritório') ? current.projeto_outro : '' }));
                        clearErrors('projeto', 'projeto_outro');
                    }}
                    placeholder="O que você está procurando?"
                    noOptionsMessage={() => 'Nenhuma opção encontrada'}
                    styles={selectStyles}
                    components={selectComponents}
                    classNames={selectClassNames}
                />
                <ErrorMessage errors={errors} field="projeto" />
            </div>

            {hasOther && (
                <div>
                    <label htmlFor={`${fieldPrefix}-projeto-outro`} className="sr-only">Digite o que você procura</label>
                    <input
                        id={`${fieldPrefix}-projeto-outro`}
                        type="text"
                        name="projeto_outro"
                        value={data.projeto_outro}
                        onChange={(event) => {
                            setData('projeto_outro', event.target.value);
                            clearErrors('projeto_outro');
                        }}
                        placeholder="Digite o que você procura"
                        className={inputClassName}
                    />
                    <ErrorMessage errors={errors} field="projeto_outro" />
                </div>
            )}

            <div>
                <label htmlFor={`${fieldPrefix}-expectativa-investimento`} className="sr-only">Quanto você deseja investir?</label>
                <Select
                    inputId={`${fieldPrefix}-expectativa-investimento`}
                    options={investmentOptions}
                    value={selectedInvestment}
                    onChange={(option) => {
                        setData('expectativa_investimento', option?.value || '');
                        clearErrors('expectativa_investimento');
                    }}
                    placeholder="Quanto você deseja investir?"
                    noOptionsMessage={() => 'Nenhuma opção encontrada'}
                    styles={selectStyles}
                    components={selectComponents}
                    classNames={selectClassNames}
                />
                <ErrorMessage errors={errors} field="expectativa_investimento" />
            </div>
        </>
    );
};
