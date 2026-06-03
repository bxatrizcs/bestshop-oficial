<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/conexao.php";

$logado = isset($_SESSION['id_usuario']);
$eh_admin = (isset($_SESSION['nivel_usuario']) && $_SESSION['nivel_usuario'] === 'admin') || (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'ADMIN');

$sql = "SELECT * FROM produtos WHERE status = 'Ativo' ORDER BY id_produto DESC";
$res = mysqli_query($conn, $sql);
$total_produtos_banco = ($res) ? mysqli_num_rows($res) : 0;

$titulo = "Vitrine Premium - BestShop";
require_once "includes/header.php";
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    html, body {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        overflow-x: hidden !important;
        background-color: #ffffff !important;
    }
    #vitrine-premium-container {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        box-sizing: border-box;
    }
    
    /* ESTRUTURA DO CARROSSEL DINÂMICO */
    .premium-carousel-container {
        position: relative;
        width: 100%;
        height: 480px;
        overflow: hidden;
        background-color: #000000;
    }
    .premium-carousel-track {
        display: flex;
        width: 300%;
        height: 100%;
        transition: transform 0.6s cubic-bezier(0.25, 1, 0.5, 1);
    }
    .premium-carousel-slide {
        width: 100.33333%;
        height: 100%;
        position: relative;
        background-size: cover;
        background-position: center;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        color: #ffffff;
        padding: 0 20px;
        box-sizing: border-box;
    }
    /* Filtro escuro para dar leitura nos textos */
    .premium-carousel-slide::before {
        content: '';
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.25);
        z-index: 1;
    }
    .premium-carousel-content {
        position: relative;
        z-index: 2;
    }
    .premium-carousel-content h1 {
        font-size: 2.6rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 5px;
        margin: 0 0 12px 0;
        text-shadow: 0 2px 14px rgba(0,0,0,0.4);
    }
    .premium-carousel-content p {
        font-size: 0.95rem;
        font-weight: 300;
        letter-spacing: 1.5px;
        margin: 0 0 30px 0;
        text-shadow: 0 2px 10px rgba(0,0,0,0.4);
    }
    .premium-hero-btn {
        background: #ffffff;
        color: #000000;
        padding: 13px 38px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 2px;
        border: none;
        cursor: pointer;
        transition: background 0.2s ease, transform 0.2s ease;
    }
    .premium-hero-btn:hover {
        background: #f5f5f7;
        transform: scale(1.02);
    }
    
    /* Setas de Controle do Carrossel */
    .premium-carousel-arrow {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(4px);
        color: #ffffff;
        border: none;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        cursor: pointer;
        z-index: 10;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        transition: background 0.2s, opacity 0.2s;
    }
    .premium-carousel-arrow:hover {
        background: rgba(255, 255, 255, 0.35);
    }
    .premium-carousel-arrow.prev { left: 20px; }
    .premium-carousel-arrow.next { right: 20px; }

    /* Indicadores (Bolinhas) */
    .premium-carousel-dots {
        position: absolute;
        bottom: 20px;
        left: 50%;
        transform: translateX(-50%);
        display: flex;
        gap: 10px;
        z-index: 10;
    }
    .premium-carousel-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.4);
        cursor: pointer;
        transition: background 0.2s, width 0.2s;
    }
    .premium-carousel-dot.active {
        background: #ffffff;
        width: 20px;
        border-radius: 4px;
    }

    /* VITRINE DE PRODUTOS */
    .premium-section-vitrine {
        padding: 60px 4% 60px 4% !important;
        max-width: 1400px !important;
        margin: 0 auto !important;
        box-sizing: border-box !important;
        min-height: 500px !important;
    }
    .premium-titulo-secao {
        font-size: 0.85rem !important;
        font-weight: 500 !important;
        text-transform: uppercase !important;
        letter-spacing: 2px !important;
        color: #1d1d1f !important;
        margin: 0 0 35px 0 !important;
    }
    .premium-grid-produtos {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 30px 16px !important;
        width: 100% !important;
    }
    @media (min-width: 768px) {
        .premium-grid-produtos { grid-template-columns: repeat(3, 1fr) !important; gap: 35px 20px !important; }
    }
    @media (min-width: 1200px) {
        .premium-grid-produtos { grid-template-columns: repeat(4, 1fr) !important; gap: 40px 24px !important; }
    }
    .premium-card-produto {
        display: flex !important;
        flex-direction: column !important;
        background: #ffffff !important;
        position: relative !important;
        text-decoration: none !important;
        border-radius: 8px !important;
        overflow: hidden !important;
    }
    .premium-img-wrapper {
        position: relative !important;
        width: 100% !important;
        padding-top: 135% !important;
        overflow: hidden !important;
        background-color: #f5f5f7 !important;
        border-radius: 8px !important;
    }
    .premium-img-wrapper img {
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        transition: transform 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94) !important;
        cursor: pointer;
    }
    .premium-card-produto:hover .premium-img-wrapper img {
        transform: scale(1.04) !important;
    }
    .premium-inline-actions {
        position: absolute !important;
        bottom: 0 !important;
        left: 0 !important;
        width: 100% !important;
        background: rgba(255, 255, 255, 0.95) !important;
        padding: 8px !important;
        box-sizing: border-box !important;
        transform: translateY(100%) !important;
        transition: transform 0.3s cubic-bezier(0.25, 1, 0.5, 1) !important;
        z-index: 5 !important;
        display: flex !important;
        gap: 6px !important;
        border-top: 1px solid #eaeaea !important;
        align-items: center !important;
    }
    .premium-card-produto:hover .premium-inline-actions,
    .premium-inline-actions.premium-focus-active {
        transform: translateY(0) !important;
    }
    .premium-select-tamanho {
        flex: 1 !important;
        height: 36px !important;
        padding: 0 8px !important;
        border: 1px solid #e2e2e2 !important;
        background: #ffffff !important;
        font-family: 'Inter', sans-serif !important;
        font-size: 0.7rem !important;
        font-weight: 500 !important;
        outline: none !important;
        cursor: pointer !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
    }
    .premium-btn-add-cart {
        width: 36px !important;
        height: 36px !important;
        background-color: #000000 !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 4px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        transition: background-color 0.2s ease !important;
    }
    .premium-btn-add-cart:hover { background-color: #333333 !important; }
    .premium-info-box { padding: 12px 2px 4px 2px !important; }
    .premium-info-box .premium-nome {
        font-size: 0.85rem !important;
        font-weight: 400 !important;
        color: #1d1d1f !important;
        margin: 0 0 6px 0 !important;
        line-height: 1.4 !important;
        cursor: pointer;
    }
    .premium-info-box .premium-preco { font-size: 0.85rem !important; font-weight: 500; color: #6e6e73 !important; }
    .premium-aviso-vazio {
        display: none;
        grid-column: 1 / -1;
        text-align: center !important;
        color: #a1a1a6 !important;
        font-size: 0.85rem !important;
        padding: 60px 0 !important;
        width: 100% !important;
    }
</style>

<div id="vitrine-premium-container">
    
    <div class="premium-carousel-container">
        <button class="premium-carousel-arrow prev" onclick="mudarSlideCarrossel(-1)"><i class="fa-solid fa-chevron-left"></i></button>
        <button class="premium-carousel-arrow next" onclick="mudarSlideCarrossel(1)"><i class="fa-solid fa-chevron-right"></i></button>
        
        <div class="premium-carousel-track" id="trackCarrossel">
            <div class="premium-carousel-slide" style="background-image: url('https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=1600&auto=format&fit=crop&q=80');">
                <div class="premium-carousel-content">
                    <h1>Nova Coleção</h1>
                    <p>Minimalismo e sofisticação urbana em cada peça.</p>
                    <button class="premium-hero-btn" onclick="rolarParaVitrine()">Descubra</button>
                </div>
            </div>
            <div class="premium-carousel-slide" style="background-image: url('https://images.unsplash.com/photo-1483985988355-763728e1935b?w=1600&auto=format&fit=crop&q=80');">
                <div class="premium-carousel-content">
                    <h1>Estilo Premium</h1>
                    <p>Design contemporâneo feito para se destacar.</p>
                    <button class="premium-hero-btn" onclick="rolarParaVitrine()">Ver Modelos</button>
                </div>
            </div>
            <div class="premium-carousel-slide" style="background-image: url('https://images.unsplash.com/photo-1469334031218-e382a71b716b?w=1600&auto=format&fit=crop&q=80');">
                <div class="premium-carousel-content">
                    <h1>Tendências Urbanas</h1>
                    <p>Essenciais modernos com cortes e caimentos impecáveis.</p>
                    <button class="premium-hero-btn" onclick="rolarParaVitrine()">Comprar Agora</button>
                </div>
            </div>
        </div>

        <div class="premium-carousel-dots">
            <div class="premium-carousel-dot active" onclick="irParaSlideCarrossel(0)"></div>
            <div class="premium-carousel-dot" onclick="irParaSlideCarrossel(1)"></div>
            <div class="premium-carousel-dot" onclick="irParaSlideCarrossel(2)"></div>
        </div>
    </div>

    <div id="ancora-vitrine"></div>

    <section class="premium-section-vitrine">
        <h2 class="premium-titulo-secao" id="tituloCategoriaVitrine">Coleção Completa</h2>
        
        <div class="premium-grid-produtos" id="gridProdutosVitrine">
            <div class="premium-aviso-vazio" id="premiumAvimsoVazio">Nenhum produto encontrado nesta categoria.</div>

            <?php 
            if ($total_produtos_banco > 0): 
                while($p = mysqli_fetch_assoc($res)):
                    $cat = !empty($p['categoria']) ? mb_strtolower(trim($p['categoria']), 'UTF-8') : 'outros';
                    $nome = !empty($p['nome']) ? htmlspecialchars($p['nome']) : 'Produto';
                    $preco = isset($p['preco']) ? number_format($p['preco'], 2, ',', '.') : '0,00';
                    $id_prod = $p['id_produto'];
                    $isAcessorio = (str_contains(strtolower($cat), 'acessorio') || str_contains(strtolower($cat), 'acessório'));
                    
                    $imagem_bruta = !empty($p['imagem']) ? $p['imagem'] : 'sem-foto.png';
                    if (strpos($imagem_bruta, 'http') === 0) {
                        $imgSrc = $imagem_bruta;
                    } else {
                        $imgSrc = (defined('BASE_URL') ? BASE_URL : '') . "uploads/" . basename($imagem_bruta);
                    }
            ?>
                <div class="premium-col-produto" data-premium-categoria="<?php echo $cat; ?>" data-premium-nome="<?php echo strtolower($nome); ?>">
                    <div class="premium-card-produto">
                        <div class="premium-img-wrapper">
                            <img src="<?php echo $imgSrc; ?>" alt="<?php echo $nome; ?>" onclick="window.location.href='usuario/produto.php?id=<?php echo $id_prod; ?>'" onerror="this.src='https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=500&auto=format&fit=crop&q=60';">
                            
                            <div class="premium-inline-actions">
                                <?php if ($isAcessorio): ?>
                                    <select class="premium-select-tamanho" onfocus="ativarFocoCard(this)" onblur="desativarFocoCard(this)">
                                        <option value="U">Tamanho Único</option>
                                    </select>
                                <?php else: ?>
                                    <select class="premium-select-tamanho" onfocus="ativarFocoCard(this)" onblur="desativarFocoCard(this)">
                                        <option value="">Tamanho</option>
                                        <option value="P">P</option>
                                        <option value="M">M</option>
                                        <option value="G">G</option>
                                    </select>
                                <?php endif; ?>

                                <button type="button" class="premium-btn-add-cart" data-id="<?php echo $id_prod; ?>" onclick="diretoAoCarrinho(event, this)">
                                    <i class="fa-solid fa-bag-shopping"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="premium-info-box">
                            <h4 class="premium-nome" onclick="window.location.href='usuario/produto.php?id=<?php echo $id_prod; ?>'"><?php echo $nome; ?></h4>
                            <div class="premium-preco">R$ <?php echo $preco; ?></div>
                        </div>
                    </div>
                </div>
            <?php 
                endwhile;
            endif; 
            ?>
        </div>
    </section>
</div>

<script>
    // LÓGICA DO CARROSSEL DE IMAGENS
    let slideAtual = 0;
    const totalSlides = 3;
    let intervaloCarrossel = setInterval(() => mudarSlideCarrossel(1), 5000); // Roda automático a cada 5s

    function atualizarCarrossel() {
        const track = document.getElementById('trackCarrossel');
        if (track) {
            track.style.transform = `translateX(-${slideAtual * 33.33333}%)`;
        }
        
        const bolinhas = document.querySelectorAll('.premium-carousel-dot');
        bolinhas.forEach((dot, index) => {
            if (index === slideAtual) dot.classList.add('active');
            else dot.classList.remove('active');
        });
    }

    function mudarSlideCarrossel(direcao) {
        clearInterval(intervaloCarrossel); // Reseta o tempo ao clicar manualmente
        slideAtual += direcao;
        if (slideAtual >= totalSlides) slideAtual = 0;
        if (slideAtual < 0) slideAtual = totalSlides - 1;
        atualizarCarrossel();
        intervaloCarrossel = setInterval(() => mudarSlideCarrossel(1), 5000);
    }

    function irParaSlideCarrossel(index) {
        clearInterval(intervaloCarrossel);
        slideAtual = index;
        atualizarCarrossel();
        intervaloCarrossel = setInterval(() => mudarSlideCarrossel(1), 5000);
    }

    function rolarParaVitrine() {
        const alvoScroll = document.getElementById('ancora-vitrine');
        if(alvoScroll) {
            alvoScroll.scrollIntoView({ behavior: 'smooth' });
        }
    }

    // ADICIONAR AO CARRINHO VIA AJAX
    function diretoAoCarrinho(event, botao) {
        event.preventDefault();
        event.stopPropagation();

        const idProduto = botao.getAttribute('data-id');
        const container = botao.closest('.premium-inline-actions');
        const selectTamanho = container.querySelector('.premium-select-tamanho');
        
        if (selectTamanho && selectTamanho.value === "") {
            alert("Por favor, selecione um tamanho antes de adicionar à sacola.");
            return;
        }

        const tamanhoSelecionado = selectTamanho ? selectTamanho.value : 'U';

        const dadosFormulario = new FormData();
        dadosFormulario.append('id_produto', idProduto);
        dadosFormulario.append('quantidade', '1');
        dadosFormulario.append('tamanho', tamanhoSelecionado);

        fetch('usuario/adicionar_carrinho.php', {
            method: 'POST',
            body: dadosFormulario
        })
        .then(resposta => resposta.json())
        .then(dados => {
            const novoTotal = (dados && dados.total_itens) ? dados.total_itens : 1;
            const seletorBadges = ["#global-cart-count", ".cart-badge-count"];
            
            seletorBadges.forEach(seletor => {
                document.querySelectorAll(seletor).forEach(el => {
                    el.textContent = novoTotal;
                    el.style.setProperty('display', 'flex', 'important');
                });
            });
        })
        .catch(erro => {
            console.error('Erro na requisição:', erro);
        });
    }

    function ativarFocoCard(selectElement) {
        const parentAction = selectElement.closest('.premium-inline-actions');
        if (parentAction) parentAction.classList.add('premium-focus-active');
    }

    function desativarFocoCard(selectElement) {
        const parentAction = selectElement.closest('.premium-inline-actions');
        if (parentAction) {
            setTimeout(() => {
                parentAction.classList.remove('premium-focus-active');
            }, 250);
        }
    }

    // FILTROS PREMIUM COM SCROLL AUTOMÁTICO CORRIGIDO
    function filtrarProdutosPremium(cat, elemento) {
        const itensMenu = document.querySelectorAll(".premium-menu-list li");
        if(itensMenu) {
            itensMenu.forEach(li => li.classList.remove("active"));
        }
        if(elemento && elemento.parentElement) {
            elemento.parentElement.classList.add("active");
        }

        const titulo = document.getElementById("tituloCategoriaVitrine");
        if(titulo) {
            if(cat === 'all') titulo.innerText = "Coleção Completa";
            else titulo.innerText = cat.toUpperCase();
        }

        const produtos = document.querySelectorAll(".premium-col-produto");
        let encontrados = 0;
        
        produtos.forEach(prod => {
            const prodCat = prod.getAttribute("data-premium-categoria") || "";
            if(cat === 'all' || prodCat.toLowerCase().trim() === cat.toLowerCase().trim()) {
                prod.style.setProperty('display', 'block', 'important');
                encontrados++;
            } else {
                prod.style.setProperty('display', 'none', 'important');
            }
        });

        const aviso = document.getElementById("premiumAvimsoVazio");
        if(aviso) {
            if(encontrados === 0) {
                aviso.style.setProperty('display', 'block', 'important');
            } else {
                aviso.style.setProperty('display', 'none', 'important');
            }
        }

        // Move a tela suavemente para baixo até a seção de produtos filtrados
        rolarParaVitrine();
    }
</script>

<?php require_once "includes/footer.php"; ?>