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
        $filePath = "/var/lib/portfolio-leads/leads.csv";
        $previousUmask = umask(0077);
        $fp = @fopen($filePath, "ab");
        umask($previousUmask);

        $saved = false;
        if ($fp !== false) {
            if (flock($fp, LOCK_EX)) {
                $stat = fstat($fp);
                if ($stat !== false) {
                    $saved = @fputcsv($fp, [
                        date("c"),
                        $old["name"],
                        $old["email"],
                        $old["company"],
                        preg_replace("/\s+/", " ", $old["message"]) ?? $old["message"],
                    ], ";", '"', "") !== false && @fflush($fp);
                    if (!$saved) {
                        @ftruncate($fp, $stat["size"]);
                    }
                }
                flock($fp, LOCK_UN);
            }
            fclose($fp);
        }

        if ($saved) {
            $_SESSION["last_form_submit"] = $now;
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            $successMessage = "Mensagem enviada com sucesso. Rodrigo respondera em breve.";
            $old = ["name" => "", "email" => "", "company" => "", "message" => ""];
        } else {
            error_log("Portfolio contact form: could not save submission");
            $errors[] = "Nao foi possivel registrar o contato agora. Tente novamente ou use um dos links de contato abaixo.";
        }
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portfolio de Rodrigo Siqueira, Data Analyst com mais de 10 anos em TI, atuacao em BI, Governanca de TI, Power BI, Python, SQL e automacao de processos.">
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
                <a href="#consultoria-ti">Atuacao</a>
                <a href="#projetos">Projetos</a>
                <a href="#contato">Contato</a>
            </nav>
        </div>
    </header>

    <main id="pagina">
        <section class="cover" id="capa">
            <div class="container cover-content">
                <p class="cover-tagline">RSiqueira Tech</p>
                <h1 class="cover-title">Data Analyst com foco em <span class="text-gold">BI</span>, <span class="text-gold">Governanca de TI</span> e automacao</h1>
                
                <p class="cover-lead">
                    Mais de 10 anos em Tecnologia da Informacao, unindo visao de negocio, analise de dados e
                    melhoria continua para transformar operacoes em resultados mensuraveis.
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
                    <p class="tagline">Data Analyst | IT Governance and Management | Business Intelligence</p>
                    <h1>Transformando <span class="text-gold">dados</span> em <span class="text-rose">decisao estrategica</span>.</h1>
                    <p class="lead">
                        Atualmente atuando na Impar com o cliente Grupo MAG, com entregas em Power BI,
                        SQL, Power Automate e sustentacao de processos de dados end-to-end.
                    </p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="#projetos">Ver projetos</a>
                        <a class="btn btn-ghost" href="#contato">Falar comigo</a>
                    </div>
                </div>
                <aside class="hero-card" data-reveal>
                    <h2>Resumo profissional</h2>
                    <div class="kpis">
                        <article>
                            <strong>10+</strong>
                            <span>anos em TI</span>
                        </article>
                        <article>
                            <strong>1+</strong>
                            <span>ano como Data Analyst</span>
                        </article>
                        <article>
                            <strong>3</strong>
                            <span>certificacoes (CPA-10, Scrum, ITIL)</span>
                        </article>
                        <article>
                            <strong>3</strong>
                            <span>idiomas (PT, EN, ES)</span>
                        </article>
                    </div>
                </aside>
            </div>
        </section>

        <section id="sobre" class="section">
            <div class="container section-grid">
                <div data-reveal>
                    <p class="eyebrow">Sobre</p>
                    <h2>Dados contam historias. <span class="text-rose">Eu transformo em acao.</span></h2>
                    <p>
                        Sou Rodrigo Siqueira, profissional com mais de 10 anos de experiencia em Tecnologia da
                        Informacao, com trajetoria em Governanca de TI, sistemas, processos e inovacao.
                    </p>
                    <p>
                        Hoje estou em transicao consolidada para Analise de Dados, unindo perfil analitico,
                        comunicacao com negocio e conhecimento tecnico em Power BI, Python e SQL para gerar
                        insights estrategicos.
                    </p>
                    <div class="about-kpis">
                        <article>
                            <strong>+10</strong>
                            <span>anos em dados e TI</span>
                        </article>
                        <article>
                            <strong>4</strong>
                            <span>empresas na trajetoria recente</span>
                        </article>
                        <article>
                            <strong>2</strong>
                            <span>anos de lideranca tecnica em TI</span>
                        </article>
                        <article>
                            <strong>1</strong>
                            <span>MBA em Governanca de TI</span>
                        </article>
                    </div>
                </div>
                <div class="info-cards" data-reveal>
                    <article>
                        <h3>BI e Analytics</h3>
                        <p>Dashboards, modelagem Fato x Dimensao e indicadores de negocio em Power BI.</p>
                    </article>
                    <article>
                        <h3>Governanca de TI</h3>
                        <p>Atuacao em ITSM, processos, KPIs, auditoria e melhoria continua em ambientes corporativos.</p>
                    </article>
                    <article>
                        <h3>Automacao de Processos</h3>
                        <p>Implementacao de fluxos com Power Automate, Power Apps e integracoes com SharePoint e SQL.</p>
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
                        <span>fev/2025 - atual</span>
                        <h3>Impar - Analista de Dados</h3>
                        <p>Atuacao no cliente Grupo MAG com Power BI, ETL, SQL Server, SharePoint e Power Automate.</p>
                    </article>
                    <article>
                        <span>dez/2023 - jan/2025</span>
                        <h3>Ativa Investimentos - Analista de Governanca de TI</h3>
                        <p>Gestao de ITSM (GLPI), controle de acessos, auditoria de processos e gestao de indicadores.</p>
                    </article>
                    <article>
                        <span>abr/2022 - dez/2023</span>
                        <h3>Grupo MAG - Analista de Sistemas e Governanca de TI</h3>
                        <p>Melhorias em Governanca com Power Platform, SharePoint, dashboards e processos de contratos.</p>
                    </article>
                    <article>
                        <span>jul/2014 - abr/2022</span>
                        <h3>Sicoob Coopvale - TI (Estagiario, Assistente e Analista)</h3>
                        <p>Lideranca tecnica em projetos de GLPI, Office 365, redes, suporte e desenvolvimento web.</p>
                    </article>
                </div>
                <div class="experience-highlights">
                    <article>
                        <h3>Foco em qualidade de dados</h3>
                        <p>Padronizacao, saneamento e estabilidade de dados para indicadores confiaveis.</p>
                    </article>
                    <article>
                        <h3>Conexao negocio + tecnologia</h3>
                        <p>Comunicacao clara entre times tecnicos e areas de negocio para acelerar entregas.</p>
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
                        <span>Power Query (M)</span>
                        <span>DAX</span>
                        <span>SQL</span>
                        <span>SQL Server</span>
                        <span>MySQL</span>
                        <span>PostgreSQL</span>
                        <span>Python</span>
                        <span>Power Automate</span>
                        <span>Power Apps</span>
                        <span>SharePoint</span>
                        <span>GLPI</span>
                        <span>ServiceNow</span>
                        <span>ITSM</span>
                        <span>Microsoft 365</span>
                        <span>Excel Avancado</span>
                        <span>ETL</span>
                        <span>Data Modeling</span>
                        <span>KPIs e metricas</span>
                        <span>Governanca de TI</span>
                        <span>Scrum</span>
                    </div>
                </div>
                <div class="results" data-reveal>
                    <article>
                        <h3>Visao de negocio</h3>
                        <p>Leitura de indicadores conectada a metas e contexto da operacao.</p>
                    </article>
                    <article>
                        <h3>Governanca e qualidade</h3>
                        <p>Definicao de metricas, processos e controles com foco em confiabilidade da informacao.</p>
                    </article>
                    <article>
                        <h3>Comunicacao executiva</h3>
                        <p>Traducao de temas tecnicos para decisores, com clareza e direcionamento pratico.</p>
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
                        <div><i style="width: 90%"></i></div>
                    </article>
                    <article>
                        <span>Consultoria TI</span>
                        <div><i style="width: 88%"></i></div>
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
                <p class="eyebrow">Atuacao</p>
                <h2>Como entrego valor em dados e governanca de TI</h2>
                <div class="services-grid">
                    <article class="service-card">
                        <h3>Inteligencia de Dados</h3>
                        <p>Dashboards, modelagem analitica e indicadores para apoiar decisao em nivel tatico e executivo.</p>
                    </article>
                    <article class="service-card">
                        <h3>Integracao e Automacao</h3>
                        <p>Fluxos com Power Automate, estruturacao de dados e integracao entre SQL Server e SharePoint.</p>
                    </article>
                    <article class="service-card">
                        <h3>Governanca e Confiabilidade</h3>
                        <p>Atuacao em ITSM, processos, auditoria e qualidade para garantir operacao previsivel.</p>
                    </article>
                    <article class="service-card">
                        <h3>Alinhamento com Negocio</h3>
                        <p>Traducao de necessidades de negocio em solucoes praticas com foco em impacto real.</p>
                    </article>
                </div>
                <div class="consulting-flow">
                    <article><strong>1.</strong><span>Mapeamento do contexto e das fontes de dados</span></article>
                    <article><strong>2.</strong><span>Modelagem, tratamento e padronizacao da informacao</span></article>
                    <article><strong>3.</strong><span>Entrega de visibilidade com dashboards e automacoes</span></article>
                    <article><strong>4.</strong><span>Melhoria continua com foco em valor para o negocio</span></article>
                </div>
            </div>
        </section>

        <section id="projetos" class="section alt">
            <div class="container" data-reveal>
                <p class="eyebrow">Projetos</p>
                <h2>Entregas aderentes ao meu historico profissional</h2>
                <div class="projects-grid">
                    <article class="project-card">
                        <h3>Dashboards de Governanca em Power BI</h3>
                        <p>Paineis para acompanhamento de contratos, pagamentos, orcamento e indicadores de TI.</p>
                        <ul>
                            <li>Power BI, DAX e Power Query (M)</li>
                            <li>Modelagem Fato x Dimensao</li>
                        </ul>
                    </article>
                    <article class="project-card">
                        <h3>Pipelines ETL e Integracao de Dados</h3>
                        <p>Integracoes entre SQL Server, SharePoint Online/On-Premises e bases corporativas.</p>
                        <ul>
                            <li>Rotinas de staging e MERGE</li>
                            <li>Saneamento e consistencia de dados</li>
                        </ul>
                    </article>
                    <article class="project-card">
                        <h3>Automacoes com Power Platform</h3>
                        <p>Fluxos e apps para reduzir erros manuais e estruturar entradas de dados.</p>
                        <ul>
                            <li>Power Automate e Power Apps</li>
                            <li>Padronizacao de processos internos</li>
                        </ul>
                    </article>
                    <article class="project-card">
                        <h3>ITSM e Governanca Operacional</h3>
                        <p>Evolucao de processos de incidentes, mudancas e controle de acessos em ambientes corporativos.</p>
                        <ul>
                            <li>GLPI, ServiceNow e KPIs</li>
                            <li>Auditoria e melhoria continua</li>
                        </ul>
                    </article>
                </div>
                <div class="project-impact">
                    <article><strong>Formacao</strong><span>MBA em Governanca e Melhores Praticas de TI (Infnet, 2018-2020).</span></article>
                    <article><strong>Graduacao</strong><span>Bacharelado em Sistemas de Informacao (Estacio, 2013-2016).</span></article>
                    <article><strong>Certificacoes</strong><span>CPA-10, Scrum Fundamentals Certification e ITIL V3.</span></article>
                </div>
            </div>
        </section>

        <section id="contato" class="section contact-section">
            <div class="container contact-grid">
                <div data-reveal>
                    <p class="eyebrow">Contato</p>
                    <h2>Vamos conversar sobre dados, BI e governanca de TI?</h2>
                    <p>
                        Preencha o formulario para conversarmos sobre seu desafio. Tambem disponivel em
                        <a href="mailto:rodrigosiqueira.ti@gmail.com">rodrigosiqueira.ti@gmail.com</a>
                        e no
                        <a href="https://www.linkedin.com/in/rodrigosiqueirati/" target="_blank" rel="noopener noreferrer">LinkedIn</a>.
                    </p>
                    <div class="contact-points">
                        <article>
                            <strong>Formato</strong>
                            <span>Atuacao full-time, projetos e sustentacao orientada a dados</span>
                        </article>
                        <article>
                            <strong>Foco</strong>
                            <span>Power BI, SQL, Python, ITSM e automacao de processos</span>
                        </article>
                        <article>
                            <strong>Atendimento</strong>
                            <span>Rio de Janeiro, remoto para todo Brasil</span>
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
