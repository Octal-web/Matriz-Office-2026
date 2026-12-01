<?php

namespace App\Services;

use App\Models\Contato;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ContactService
{
    /** Campos do formulário que podem receber os erros devolvidos pela API. */
    private const CAMPOS_FORMULARIO = ['nome', 'email', 'telefone', 'cep', 'expectativa_investimento'];

    private const CLIENTE = 'matrizoffice';
    private const PROJETO = 'lpmatrizoffice';

    public function create(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $cepData = $this->fetchCepData($data['cep']);

            if (!$cepData) {
                throw new \Exception('Por favor, informe um CEP válido.');
            }

            $contactData = $this->prepareContactData($data, $cepData);

            $contato = Contato::create($contactData);


            $payload = [
                'nome' => $contato->nome,
                'email' => $contato->email,
                'telefone' => $contato->telefone,
                'cliente' => self::CLIENTE,
                'projeto' => self::PROJETO,
                'cep' => preg_replace('/[^0-9]/', '', $data['cep']),
                'uf' => $cepData['uf'] ?? null,
                'cidade' => $cepData['localidade'] ?? null,
                'origem' => $data['origem'] ?? null,
                'campanha' => $data['campanha'] ?? null,
                'grupo' => $data['grupo'] ?? null,
                'anuncio' => $data['anuncio'] ?? null,
                'termo' => $data['termo'] ?? null,
                'posicao_formulario' => $data['posicao_formulario'] ?? null,
                'entrada' => $data['entrada'] ?? now(),
                'newsletter' => $data['newsletter'] ?? false,
                'user_agent' => request()->userAgent(),
                'expectativa_investimento' => $data['expectativa_investimento'],
            ];

            $result = $this->post('/leads', $payload);

            $data['cidade'] = $contato->cidade;
            $data['email'] = $contato->email;
            $data['projeto'] = $contato->projeto;
            $data['expectativa_investimento'] = $contato->expectativa_investimento;

            $email = $this->sendEmail($data);

            return [
                'token' => $result['token'],
            ];
        });
    }

    protected function fetchCepData(string $cep): ?array
    {
        $cep = preg_replace('/[^0-9]/', '', $cep);

        try {
            $response = Http::timeout(30)
                ->get("https://viacep.com.br/ws/{$cep}/json/");

            if (!$response->successful()) {
                return null;
            }

            $data = $response->json();

            if (($data['erro'] ?? false) === true) {
                return null;
            }

            return $data;
        } catch (\Throwable $exception) {
            report($exception);

            return null;
        }
    }

    protected function prepareContactData(array $data, array $cepData): array
    {
        $projetos = $data['projeto'] ?? [];

        if (($key = array_search('Outros itens de escritório', $projetos, true)) !== false && !empty($data['projeto_outro'])) {
            $projetos[$key] = $data['projeto_outro'];
        }

        return [
            'nome' => $data['nome'],
            'telefone' => $data['telefone'],
            'email' => $data['email'] ?? null,
            'cep' => preg_replace('/[^0-9]/', '', $data['cep']),
            'uf' => $cepData['uf'] ?? null,
            'endereco' => $cepData['logradouro'] ?? null,
            'bairro' => $cepData['bairro'] ?? null,
            'cidade' => $cepData['localidade'] ?? null,
            'projeto' => $projetos ? implode(', ', $projetos) : null,
            'expectativa_investimento' => $data['expectativa_investimento'],
            'token' => md5(uniqid(rand(), true)),
        ];
    }

    // protected function countConversions(?string $email): int
    // {
    //     if (!$email) {
    //         return 0;
    //     }

    //     return Lead::query()
    //         ->where([
    //             'email' => $email,
    //             'cliente' => 'matrizoffice',
    //             'projeto' => 'lpmatrizoffice',
    //         ])
    //         ->count();
    // }

    // protected function createLead(Contato $contato, array $data, int $conversoes, ?string $horaEntrada, ?string $posicaoFormulario): Lead {
    //     return Lead::create([
    //         'nome' => $contato->nome,
    //         'email' => $contato->email,
    //         'telefone' => $contato->telefone,
    //         'cep' => $contato->cep,
    //         'uf' => $contato->uf,
    //         'cidade' => $contato->cidade,
    //         'conversoes' => $conversoes,
    //         'cliente' => 'matrizoffice',
    //         'projeto' => 'lpmatrizoffice',
    //         'observacao' => 'Projetos desejados: ' . $contato->projeto,
    //         'expectativa_investimento' => $contato->expectativa_investimento,
    //         'token' => $contato->token,
    //         'entrada' => $horaEntrada
    //             ? Carbon::parse($horaEntrada)
    //             : null,
    //         'dispositivo' => $this->detectDevice(),
    //         'posicao_formulario' => $posicaoFormulario,
    //         'newsletter' => $data['newsletter'] ?? false,

    //         'origem' => $data['origem'] ?? null,
    //         'campanha' => $data['campanha'] ?? null,
    //         'grupo' => $data['grupo'] ?? null,
    //         'anuncio' => $data['anuncio'] ?? null,
    //     ]);
    // }

    protected function sendEmail(array $data): void
    {
        if (!empty($data['email'])) {
            Mail::send('emails.contact', $data, function ($message) use ($data) {
                $message->from('noreply@matrizoffice.com.br', 'Matriz Office')
                    ->to($data['email'])
                    ->bcc('rafael@8poroito.com.br')
                    ->subject('[Matriz Office] Entraremos em contato com você logo em seguida');
            });
        }

        Mail::send('emails.lead', $data, function ($message) use ($data) {
            $message->from('noreply@matrizoffice.com.br', 'Matriz Office')
                ->to(['marketing1@matrizoffice.com.br', 'contato@matrizoffice.com.br', 'vendasgo@matrizoffice.com.br'])
                ->bcc('rafael@8poroito.com.br')
                ->subject('Um novo prospect de contato se cadastrou através da Landing Page');
        });
    }

    /**
     * Envia o payload à API do Oráculo e devolve o `data` da resposta.
     *
     * Erros 422 por campo voltam ao formulário; o resto vira erro genérico (e vai pro log).
     */
    protected function post(string $endpoint, array $payload): array
    {
        $url = rtrim((string) config('services.oraculo.url'), '/')  . $endpoint;

        try {
            $response = Http::withToken((string) config('services.oraculo.token'))
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post($url, $payload);
        } catch (ConnectionException $exception) {
            report($exception);

            throw $this->genericError("Sem conexão com {$url}: {$exception->getMessage()}");
        }

        if ($response->successful()) {
            return $response->json('data');
        }

        $errors = array_intersect_key(
            (array) $response->json('errors', []),
            array_flip(self::CAMPOS_FORMULARIO),
        );

        if ($response->status() === 422 && !empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        report(new RuntimeException(sprintf(
            'Oráculo API %s respondeu %d: %s',
            $endpoint,
            $response->status(),
            $response->body(),
        )));

        throw $this->genericError(sprintf(
            'API respondeu %d: %s',
            $response->status(),
            $response->json('message') ?? $response->body(),
        ));
    }

    /**
     * Erro geral do formulário (campo `form`). Com APP_DEBUG=true mostra o detalhe técnico.
     */
    protected function genericError(?string $detail = null): ValidationException
    {
        $message = 'Não foi possível enviar seu cadastro agora. Tente novamente em instantes.';

        if ($detail && config('app.debug')) {
            $message .= " [{$detail}]";
        }

        return ValidationException::withMessages(['form' => $message]);
    }

    protected function buildObservations(array $data): ?string
    {
        $observations = [];

        $this->appendObservation($observations, 'Profissão', $data['cargo'] ?? null);
        $this->appendObservation($observations, 'Possui sócio', $data['possui_socio'] ? 'Sim' : 'Não');

        if (empty($observations)) {
            return null;
        }

        return implode(";\n", $observations) . ";\n";
    }

    protected function appendObservation(array &$observations, string $label, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $observations[] = "{$label}: {$value}";
    }


    protected function detectDevice(): string
    {
        $mobileAgents = [
            'iPhone',
            'iPad',
            'Android',
            'BlackBerry',
            'Windows Phone',
        ];

        $userAgent = request()->userAgent() ?? '';

        foreach ($mobileAgents as $agent) {
            if (stripos($userAgent, $agent) !== false) {
                return 'Mobile';
            }
        }

        return 'Computador';
    }
}
