=== Media Usage Checker ===
Contributors: michelechesi
Tags: mídia, mídia não utilizada, limpeza, biblioteca de mídia, quarentena
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lista as mídias não anexadas, mostra onde elas ainda são usadas e, opcionalmente, move arquivos não utilizados para uma quarentena.

== Description ==

Lista todas as mídias sem vínculo com um post e mostra, para cada arquivo, onde ele ainda é usado (conteúdo, metadados, opções, Enfold etc.). A verificação é somente leitura; os arquivos só são alterados com um clique explícito.

* Quarentena: mova candidatos para uma pasta protegida, restaure-os ou exclua-os permanentemente.
* Data de acesso e limpeza automática opcional de mídias não utilizadas e não requisitadas há X meses (nunca exclui automaticamente).
* Análise do log de acesso no navegador: mostra se as mídias ainda são requisitadas (nenhum endereço IP ou user agent é armazenado).
* Duplicatas e entradas sem arquivo são detectadas e protegidas.

“Nenhuma correspondência” é uma indicação, não uma prova. Sempre faça um backup antes de excluir.

== Installation ==

1. Envie o ZIP em Plugins → Adicionar novo → Enviar plugin e ative-o.
2. Abra Mídia → Usage Checker e inicie a verificação.
3. Ao migrar da pasta antiga medien-verwendungspruefer, desative e exclua antes a versão antiga; as configurações e a quarentena são mantidas.

== Changelog ==

= 1.11.0 =
* Novo botão “Baixar e depois excluir permanentemente” na visualização de quarentena: reúne as mídias selecionadas (originais, tamanhos e backups) em um ZIP, inicia o download e pergunta mais uma vez antes de excluir.

= 1.10.1 =
* Antes de excluir mídias permanentemente, um aviso lembra de criar um backup de uploads se o UpdraftPlus estiver instalado.

= 1.10.0 =
* Se o UpdraftPlus estiver ativo, um novo botão inicia um backup somente da pasta uploads (recomendado antes de excluir mídias permanentemente). Ele é executado em segundo plano via WP-Cron com suas configurações de armazenamento do UpdraftPlus; um link abre a página do UpdraftPlus.

= 1.9.0 =
* Análise opcional do frontend: busca todos os tipos de conteúdo públicos, arquivos de termos/autores/datas e as folhas de estilo encontradas (incl. @import) e procura mídias na saída renderizada. Encontra mídias usadas apenas pela saída do tema ou de plugins. A limpeza automática repete a análise do frontend se a última análise manual a usou.

= 1.8.2 =
* Traduções adicionadas: espanhol, português (Brasil), holandês, polonês, japonês e chinês (simplificado).

= 1.8.1 =
* Adicionado um link “Configurações” na lista de plugins que abre a página do plugin.

= 1.8.0 =
* Atualizações automáticas via releases do GitHub (Plugin Update Checker 6.x) com popup “Ver detalhes” localizado; o inglês agora é o idioma de origem (alemão, dinamarquês, italiano e francês como traduções); nome “Media Usage Checker”; slug, pasta e text domain renomeados para wp-media-usage-checker.

= 1.7.0 =
* Candidatos que não podem ser movidos (duplicatas de itens em uso, arquivos ausentes) são detectados e sinalizados; novas ações para excluir apenas a entrada; a execução automática os ignora.

= 1.6.1 =
* Os cartões do resumo ficam em uma única linha em telas largas.

= 1.6.0 =
* O cartão “Candidatos” conta em tempo real apenas mídias não utilizadas fora da quarentena; novo cartão “Tamanho da quarentena”.

= 1.5.0 =
* Fusão com o “Medien-Aufräumer”: data de acesso, coluna e filtro “Último acesso”, caixa de configurações e execução automática opcional via WP-Cron (só move para a quarentena, nunca exclui).

= 1.4.0 =
* Opção para excluir a pasta de quarentena dos backups do UpdraftPlus.

= 1.3.2 =
* Correção: em seleções grandes com duplicatas, “Não é candidato” não é mais informado para mídias já movidas pelo grupo de duplicatas.

= 1.3.1 =
* Correção: “Selecionar tudo” marca todos os resultados do filtro atual; ações em massa são executadas em lotes de 25.

= 1.3.0 =
* Análise do log de acesso (no navegador), coluna e filtro “Requisições”, aviso adicional antes da quarentena, colunas CSV.

= 1.2.2 =
* Correção: duplicatas são tratadas como grupo ao mover; um arquivo usado por outra entrada não é mais movido.

= 1.2.1 =
* Correção: mensagem mais clara com o caminho esperado; arquivos ausentes são marcados como “Arquivo ausente”.

= 1.2.0 =
* Cabeçalhos de tabela ordenáveis (no servidor, sobre todos os resultados), operáveis pelo teclado.

= 1.1.0 =
* Quarentena com restauração e exclusão permanente, filtro “Em quarentena”, ações em massa, verificações de segurança.

= 1.0.0 =
* Primeira versão: verificação, filtros, pesquisa, paginação, exportação CSV, somente leitura.
