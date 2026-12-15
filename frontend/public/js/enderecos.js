import { pessoasApi } from './api.js';
import { formatarCpf } from './cpf.js';

const formulario = document.querySelector('#form-endereco');
const pessoa = document.querySelector('#pessoa');
const campos = document.querySelector('#campos-endereco');
const salvar = document.querySelector('#salvar');
const cancelar = document.querySelector('#cancelar');
const mensagem = document.querySelector('#mensagem');
const estadoLista = document.querySelector('#estado-lista');
const lista = document.querySelector('#lista');
const linhas = document.querySelector('#linhas');
const api = pessoasApi.enderecos;
const entradas = Array.from(campos.querySelectorAll('[name]'));

let enderecoEmEdicao = null;
let ocupado = false;

function informar(texto, tipo = 'info') {
  mensagem.textContent = texto;
  mensagem.className = 'mensagem mensagem--' + tipo;
  mensagem.hidden = !texto;
}

function mostrarErros(fields = {}) {
  for (const entrada of entradas) {
    const texto = fields[entrada.name] ?? '';
    const erro = document.querySelector('#erro-' + entrada.name);
    erro.textContent = texto;
    erro.hidden = !texto;
    entrada.classList.toggle('campo-invalido', Boolean(texto));
    if (texto) {
      entrada.setAttribute('aria-invalid', 'true');
    } else {
      entrada.removeAttribute('aria-invalid');
    }
  }
}

function limparEdicao() {
  enderecoEmEdicao = null;
  entradas.forEach((entrada) => { entrada.value = ''; });
  document.querySelector('#titulo-endereco').textContent = 'Novo endereço';
  salvar.textContent = 'Cadastrar endereço';
  cancelar.hidden = true;
  mostrarErros();
}

function editar(endereco) {
  enderecoEmEdicao = endereco.id;
  entradas.forEach((entrada) => { entrada.value = endereco[entrada.name] ?? ''; });
  document.querySelector('#titulo-endereco').textContent = 'Editar endereço';
  salvar.textContent = 'Salvar alterações';
  cancelar.hidden = false;
  mostrarErros();
  informar('');
  document.querySelector('#cep').focus();
}

function definirOcupado(valor) {
  ocupado = valor;
  pessoa.disabled = valor || pessoa.options.length <= 1;
  campos.disabled = valor || !pessoa.value;
  salvar.disabled = campos.disabled;
  cancelar.disabled = valor;
  linhas.querySelectorAll('button').forEach((botao) => { botao.disabled = valor; });
}

function botaoAcao(texto, operacao) {
  const botao = document.createElement('button');
  botao.type = 'button';
  botao.className = texto === 'Excluir' ? 'botao-acao botao-acao--perigo' : 'botao-acao';
  botao.textContent = texto;
  botao.addEventListener('click', () => { if (!ocupado) operacao(); });
  return botao;
}

function criarLinha(endereco) {
  const linha = document.createElement('tr');
  const valores = [
    [endereco.logradouro, endereco.numero, endereco.complemento].filter(Boolean).join(', '),
    endereco.bairro,
    endereco.cidade + ' / ' + endereco.uf,
    endereco.cep.replace(/^(\d{5})(\d{3})$/, '$1-$2'),
  ];
  for (const valor of valores) {
    const celula = linha.insertCell();
    celula.textContent = valor;
  }
  const acoes = document.createElement('div');
  acoes.className = 'grupo-acoes';
  acoes.append(
    botaoAcao('Editar', () => editar(endereco)),
    botaoAcao('Excluir', () => excluir(endereco)),
  );
  linha.insertCell().append(acoes);
  return linha;
}

async function carregarEnderecos() {
  linhas.replaceChildren();
  lista.hidden = true;
  estadoLista.hidden = false;
  if (!pessoa.value) {
    estadoLista.textContent = 'Selecione uma pessoa para ver seus endereços.';
    return;
  }
  estadoLista.textContent = 'Carregando endereços…';
  try {
    const enderecos = await api.listar(pessoa.value);
    linhas.replaceChildren(...enderecos.map(criarLinha));
    lista.hidden = enderecos.length === 0;
    estadoLista.hidden = enderecos.length > 0;
    estadoLista.textContent = 'Esta pessoa ainda não tem endereços cadastrados.';
  } catch (erro) {
    estadoLista.textContent = 'Não foi possível carregar os endereços.';
    throw erro;
  }
}

async function executar(operacao) {
  if (ocupado) return;

  definirOcupado(true);
  informar('');
  try {
    await operacao();
  } catch (erro) {
    mostrarErros(erro.fields);
    informar(erro.message, 'erro');
  } finally {
    definirOcupado(false);
    campos.querySelector('[aria-invalid="true"]')?.focus();
  }
}

async function excluir(endereco) {
  if (!window.confirm('Excluir o endereço em ' + endereco.logradouro + ', ' + endereco.numero + '?')) return;

  await executar(async () => {
    await api.remover(pessoa.value, endereco.id);
    if (enderecoEmEdicao === endereco.id) limparEdicao();
    await carregarEnderecos();
    informar('Endereço excluído.', 'sucesso');
  });
}

formulario.addEventListener('submit', (evento) => {
  evento.preventDefault();
  if (!pessoa.value) return;

  const dados = Object.fromEntries(new FormData(formulario));
  mostrarErros();
  void executar(async () => {
    const editando = enderecoEmEdicao !== null;
    if (editando) {
      await api.atualizar(pessoa.value, enderecoEmEdicao, dados);
    } else {
      await api.criar(pessoa.value, dados);
    }
    limparEdicao();
    await carregarEnderecos();
    informar(editando ? 'Endereço atualizado.' : 'Endereço cadastrado.', 'sucesso');
  });
});

cancelar.addEventListener('click', () => {
  limparEdicao();
  informar('');
  document.querySelector('#cep').focus();
});

pessoa.addEventListener('change', () => {
  limparEdicao();
  void executar(carregarEnderecos);
});

void executar(async () => {
  const pessoas = await pessoasApi.listar();
  for (const cadastro of pessoas) {
    pessoa.add(new Option(cadastro.nome + ' · ' + formatarCpf(cadastro.cpf), cadastro.id));
  }
  if (pessoas.length === 0) {
    estadoLista.textContent = 'Cadastre uma pessoa na página Pessoas para adicionar seu primeiro endereço.';
    return;
  }
  const selecionada = new URLSearchParams(window.location.search).get('pessoa');
  if (pessoas.some((cadastro) => String(cadastro.id) === selecionada)) {
    pessoa.value = selecionada;
  }
  await carregarEnderecos();
});
