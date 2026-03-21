<?php
declare(strict_types=1);

session_set_cookie_params([
    "httponly" => true,
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "samesite" => "Lax",
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function setSecurityHeaders(): void
{
    header("Content-Type: text/html; charset=UTF-8");
    header("X-Frame-Options: SAMEORIGIN");
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

function readInput(string $key): string
{
    $value = filter_input(INPUT_POST, $key, FILTER_UNSAFE_RAW);
    if (!is_string($value)) {
        return "";
    }

    return trim($value);
}

setSecurityHeaders();

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$successMessage = "";
$old = [
    "name" => "",
    "email" => "",
    "company" => "",
    "message" => "",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $postedCsrf = readInput("csrf_token");
    $honeypot = readInput("website");

    if (!hash_equals($_SESSION["csrf_token"], $postedCsrf)) {
        $errors[] = "Falha de seguranca ao validar o formulario.";
    }

    if ($honeypot !== "") {
        $errors[] = "Nao foi possivel enviar. Tente novamente.";
    }

    $lastSubmit = isset($_SESSION["last_form_submit"]) ? (int) $_SESSION["last_form_submit"] : 0;
    $now = time();
    if ($lastSubmit > 0 && ($now - $lastSubmit) < 20) {
        $errors[] = "Aguarde alguns segundos antes de enviar novamente.";
    }

    $old["name"] = readInput("name");
    $old["email"] = readInput("email");
    $old["company"] = readInput("company");
    $old["message"] = readInput("message");

    if ($old["name"] === "" || strlen($old["name"]) < 3 || strlen($old["name"]) > 100) {
        $errors[] = "Informe um nome valido (3 a 100 caracteres).";
    }

    if (!filter_var($old["email"], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Informe um e-mail valido.";
    }

    if ($old["company"] !== "" && strlen($old["company"]) > 120) {
        $errors[] = "Empresa deve ter no maximo 120 caracteres.";
    }

    if ($old["message"] === "" || strlen($old["message"]) < 20 || strlen($old["message"]) > 1600) {
        $errors[] = "A mensagem deve ter entre 20 e 1600 caracteres.";
    }

    if (!$errors) {
        $storageDir = __DIR__ . DIRECTORY_SEPARATOR . "storage";
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0755, true);
        }

        $filePath = $storageDir . DIRECTORY_SEPARATOR . "leads.csv";
        $fp = fopen($filePath, "ab");

        if ($fp === false) {
            $errors[] = "Nao foi possivel registrar o contato agora.";
        } else {
            if (flock($fp, LOCK_EX)) {
                fputcsv($fp, [
                    date("c"),
                    $old["name"],
                    $old["email"],
                    $old["company"],
                    preg_replace("/\\s+/", " ", $old["message"]) ?? $old["message"],
                ], ";");
                fflush($fp);
                flock($fp, LOCK_UN);
                $_SESSION["last_form_submit"] = $now;
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                $successMessage = "Mensagem enviada com sucesso. Rodrigo respondera em breve.";
                $old = ["name" => "", "email" => "", "company" => "", "message" => ""];
            } else {
                $errors[] = "Nao foi possivel finalizar o envio agora. Tente novamente.";
            }
            fclose($fp);
        }
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portfolio de Rodrigo Siqueira na RSiqueira Tech, unindo Analise de Dados e Consultoria Especializada em TI para ganhos de performance e governanca.">
    <title>Rodrigo Siqueira | RSiqueira Tech</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="container nav-wrap">
            <a href="#capa" class="brand" aria-label="Ir para capa">
                <img src="Pics/pngLOGO.png" alt="RSiqueira Tech" class="brand-logo">
            </a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
            <nav id="menu" class="nav-menu" aria-label="Navegacao principal">
                <a href="#inicio">Inicio</a>
                <a href="#sobre">Sobre</a>
                <a href="#experiencias">Experiencias</a>
                <a href="#habilidades">Habilidades</a>
                <a href="#consultoria-ti">Consultoria TI</a>
                <a href="#projetos">Projetos</a>
                <a href="#contato">Contato</a>
            </nav>
        </div>
    </header>

    <main id="pagina">
        <section class="cover" id="capa">
            <div class="container cover-content">
                <p class="cover-tagline">RSiqueira Tech</p>
                <h1 class="cover-title">Consultoria de <span class="text-gold">Tecnologia</span> especializada em <span class="text-gold">dados</span></h1>
                
                <p class="cover-lead">
                    Unimos inteligencia de dados, arquitetura de solucao e estrategia de tecnologia para gerar
                    eficiencia operacional, previsibilidade e crescimento sustentavel.
                </p>
                <a class="cover-scroll" href="#inicio" aria-label="Descer para o inicio do site">
                    <span>Explorar portfolio</span>
                    <span class="arrow-down" aria-hidden="true"></span>
                </a>
            </div>
        </section>

        <section class="hero" id="inicio">
            <div class="container hero-grid">
                <div class="hero-copy" data-reveal>
                    <p class="tagline">Analise de Dados + Consultoria Especializada em TI</p>
                    <h1>Transformando <span class="text-gold">insights</span> em <span class="text-rose">resultados</span> com tecnologia aplicada.</h1>
                    <p class="lead">
                        Atuacao em BI, engenharia de dados e consultoria de TI para apoiar lideranca,
                        otimizar operacoes e estruturar decisoes com confianca.
                    </p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="#projetos">Ver projetos</a>
                        <a class="btn btn-ghost" href="#contato">Falar comigo</a>
                    </div>
                </div>
                <aside class="hero-card" data-reveal>
                    <h2>Resumo de resultados em Dados e TI</h2>
                    <div class="kpis">
                        <article>
                            <strong>80+</strong>
                            <span>dashboards entregues</span>
                        </article>
                        <article>
                            <strong>250+</strong>
                            <span>KPIs modelados</span>
                        </article>
                        <article>
                            <strong>-32%</strong>
                            <span>tempo medio de analise</span>
                        </article>
                        <article>
                            <strong>99.5%</strong>
                            <span>confiabilidade de pipelines</span>
                        </article>
                    </div>
                </aside>
            </div>
        </section>

        <section id="sobre" class="section">
            <div class="container section-grid">
                <div data-reveal>
                    <p class="eyebrow">Sobre</p>
                    <h2>Dados contam historias. <span class="text-rose">Eu transformo em direcao.</span></h2>
                    <p>
                        Sou Rodrigo Siqueira, profissional da RSiqueira Tech, com atuacao em Analise de Dados e
                        Consultoria Especializada em TI para transformar dados e infraestrutura em resultado.
                    </p>
                    <p>
                        Minha abordagem combina negocio + dados + arquitetura de tecnologia para entregar respostas
                        claras, acionaveis e sustentaveis.
                    </p>
                    <div class="about-kpis">
                        <article>
                            <strong>+12</strong>
                            <span>anos em dados e TI</span>
                        </article>
                        <article>
                            <strong>+40</strong>
                            <span>empresas atendidas</span>
                        </article>
                        <article>
                            <strong>+300</strong>
                            <span>automacoes implantadas</span>
                        </article>
                        <article>
                            <strong>+95%</strong>
                            <span>satisfacao em projetos</span>
                        </article>
                    </div>
                </div>
                <div class="info-cards" data-reveal>
                    <article>
                        <h3>BI e Visualizacao</h3>
                        <p>Paineis executivos com narrativa orientada a decisao.</p>
                    </article>
                    <article>
                        <h3>Arquitetura e Integracao TI</h3>
                        <p>Integracoes e desenho tecnico para reduzir retrabalho e aumentar escala.</p>
                    </article>
                    <article>
                        <h3>Consultoria Estrategica de TI</h3>
                        <p>Roadmaps tecnicos alinhados ao negocio e governanca operacional.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="experiencias" class="section alt">
            <div class="container" data-reveal>
                <p class="eyebrow">Experiencias</p>
                <h2>Trajetoria profissional orientada a performance</h2>
                <div class="timeline">
                    <article>
                        <span>2023 - Atual</span>
                        <h3>Senior Data Analyst</h3>
                        <p>Estruturacao de arquitetura de dashboards corporativos e governanca de metricas.</p>
                    </article>
                    <article>
                        <span>2020 - 2023</span>
                        <h3>BI Analyst</h3>
                        <p>Desenvolvimento de paineis interativos e automatizacao de relatorios operacionais.</p>
                    </article>
                    <article>
                        <span>2017 - 2020</span>
                        <h3>Data Specialist</h3>
                        <p>Modelagem de dados, analise exploratoria e implantacao de rotinas SQL para negocio.</p>
                    </article>
                </div>
                <div class="experience-highlights">
                    <article>
                        <h3>Governanca de indicadores</h3>
                        <p>Padronizacao de metricas para diretoria e operacao com visao unica de performance.</p>
                    </article>
                    <article>
                        <h3>Escala com qualidade</h3>
                        <p>Evolucao de solucoes analiticas sem perda de confiabilidade nem aumento de retrabalho.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="habilidades" class="section">
            <div class="container section-grid">
                <div data-reveal>
                    <p class="eyebrow">Habilidades</p>
                    <h2>Ferramentas e competencias tecnicas</h2>
                    <div class="skill-cloud">
                        <span>Power BI</span>
                        <span>SQL</span>
                        <span>Python</span>
                        <span>Excel Avancado</span>
                        <span>ETL</span>
                        <span>Data Modeling</span>
                        <span>DAX</span>
                        <span>Power Query</span>
                        <span>Storytelling com Dados</span>
                        <span>Forecasting</span>
                        <span>Arquitetura de Solucoes</span>
                        <span>Integracao de Sistemas</span>
                        <span>Governanca de TI</span>
                        <span>Observabilidade</span>
                    </div>
                </div>
                <div class="results" data-reveal>
                    <article>
                        <h3>Visao de negocio</h3>
                        <p>Leitura de indicadores conectada a metas e contexto da operacao.</p>
                    </article>
                    <article>
                        <h3>Governanca e qualidade</h3>
                        <p>Definicao de metricas, padroes e consistencia de fonte a dashboard.</p>
                    </article>
                    <article>
                        <h3>Comunicacao executiva</h3>
                        <p>Analises com linguagem objetiva para decisores tecnicos e nao tecnicos.</p>
                    </article>
                </div>
            </div>
            <div class="container skill-levels-wrap" data-reveal>
                <div class="skill-levels">
                    <article>
                        <span>BI e Dashboards</span>
                        <div><i style="width: 94%"></i></div>
                    </article>
                    <article>
                        <span>SQL e Modelagem</span>
                        <div><i style="width: 92%"></i></div>
                    </article>
                    <article>
                        <span>Consultoria TI</span>
                        <div><i style="width: 89%"></i></div>
                    </article>
                    <article>
                        <span>Automacao de Processos</span>
                        <div><i style="width: 87%"></i></div>
                    </article>
                </div>
            </div>
        </section>

        <section id="consultoria-ti" class="section alt">
            <div class="container" data-reveal>
                <p class="eyebrow">Consultoria TI</p>
                <h2>Consultoria especializada para ambientes orientados a dados</h2>
                <div class="services-grid">
                    <article class="service-card">
                        <h3>Arquitetura e Modernizacao</h3>
                        <p>Desenho de arquitetura de dados e aplicacoes para escalar com seguranca e desempenho.</p>
                    </article>
                    <article class="service-card">
                        <h3>Integracao e Automacao</h3>
                        <p>Integracao entre sistemas e automacao de rotinas para reduzir trabalho manual e erros.</p>
                    </article>
                    <article class="service-card">
                        <h3>Governanca e Confiabilidade</h3>
                        <p>Padroes de qualidade, rastreabilidade e monitoramento para operacao previsivel.</p>
                    </article>
                    <article class="service-card">
                        <h3>Acompanhamento Estrategico</h3>
                        <p>Consultoria recorrente com visao executiva e tecnica para orientar decisoes de tecnologia.</p>
                    </article>
                </div>
                <div class="consulting-flow">
                    <article><strong>1.</strong><span>Diagnostico tecnico e de negocio</span></article>
                    <article><strong>2.</strong><span>Plano tatico com prioridades reais</span></article>
                    <article><strong>3.</strong><span>Execucao assistida e transferencia de conhecimento</span></article>
                    <article><strong>4.</strong><span>Monitoramento de resultados e melhoria continua</span></article>
                </div>
            </div>
        </section>

        <section id="projetos" class="section alt">
            <div class="container" data-reveal>
                <p class="eyebrow">Projetos</p>
                <h2>Cases em Dados e Consultoria em TI</h2>
                <div class="projects-grid">
                    <article class="project-card">
                        <h3>BI Comercial 360</h3>
                        <p>Painel com funil de vendas, margem e previsao para tomada de decisao semanal.</p>
                        <ul>
                            <li>Power BI + SQL</li>
                            <li>Reducao de 27% no tempo de reuniao</li>
                        </ul>
                    </article>
                    <article class="project-card">
                        <h3>Plano Diretor de Dados e TI</h3>
                        <p>Diagnostico tecnico com roadmap de arquitetura, governanca e indicadores executivos.</p>
                        <ul>
                            <li>Assessment + arquitetura alvo</li>
                            <li>Priorizacao por impacto e esforco</li>
                        </ul>
                    </article>
                    <article class="project-card">
                        <h3>Monitor de Operacao Logistica</h3>
                        <p>Indicadores de SLA, lead time e ruptura para agir em desvios em tempo habil.</p>
                        <ul>
                            <li>ETL + modelagem dimensional</li>
                            <li>Queda de 18% nas ocorrencias criticas</li>
                        </ul>
                    </article>
                    <article class="project-card">
                        <h3>Score de Prioridade de Clientes</h3>
                        <p>Modelo analitico para ordenar carteira comercial por potencial de conversao.</p>
                        <ul>
                            <li>Python + SQL + BI</li>
                            <li>Aumento de 14% na taxa de fechamento</li>
                        </ul>
                    </article>
                </div>
                <div class="project-impact">
                    <article><strong>ROI Analitico</strong><span>Projetos orientados a retorno financeiro e velocidade de decisao.</span></article>
                    <article><strong>Escalabilidade</strong><span>Solucoes prontas para crescer com operacao, sem refazer base tecnica.</span></article>
                    <article><strong>Governanca</strong><span>Documentacao, padroes e rastreabilidade para continuidade interna.</span></article>
                </div>
            </div>
        </section>

        <section id="contato" class="section contact-section">
            <div class="container contact-grid">
                <div data-reveal>
                    <p class="eyebrow">Contato</p>
                    <h2>Precisa transformar dados e TI em estrategia?</h2>
                    <p>
                        Preencha o formulario para conversarmos sobre seu desafio. Tambem disponivel em
                        <a href="mailto:rodrigo.siqueira@email.com">rodrigo.siqueira@email.com</a>.
                    </p>
                    <div class="contact-points">
                        <article>
                            <strong>Formato</strong>
                            <span>Consultoria por projeto ou recorrente mensal</span>
                        </article>
                        <article>
                            <strong>Foco</strong>
                            <span>Dados, BI, arquitetura e governanca de TI</span>
                        </article>
                        <article>
                            <strong>Atendimento</strong>
                            <span>Remoto para todo Brasil e presencial sob demanda</span>
                        </article>
                    </div>
                </div>

                <form method="post" class="contact-form" data-reveal novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]); ?>">

                    <label class="honeypot" for="website">Website</label>
                    <input class="honeypot" type="text" id="website" name="website" tabindex="-1" autocomplete="off">

                    <?php if ($errors): ?>
                        <div class="alert alert-error" role="alert">
                            <strong>Revise os campos:</strong>
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($successMessage !== ""): ?>
                        <div class="alert alert-success" role="status">
                            <?= e($successMessage); ?>
                        </div>
                    <?php endif; ?>

                    <label for="name">Nome</label>
                    <input id="name" name="name" type="text" maxlength="100" required value="<?= e($old["name"]); ?>">

                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" maxlength="120" required value="<?= e($old["email"]); ?>">

                    <label for="company">Empresa (opcional)</label>
                    <input id="company" name="company" type="text" maxlength="120" value="<?= e($old["company"]); ?>">

                    <label for="message">Mensagem</label>
                    <textarea id="message" name="message" minlength="20" maxlength="1600" required><?= e($old["message"]); ?></textarea>

                    <button type="submit" class="btn btn-primary">Enviar mensagem</button>
                </form>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-wrap">
            <p>&copy; <span id="year"><?= e((string) date("Y")); ?></span> RSiqueira Tech - Rodrigo Siqueira. Todos os direitos reservados.</p>
            <a href="#inicio">Voltar ao topo</a>
        </div>
    </footer>
</body>
</html>
