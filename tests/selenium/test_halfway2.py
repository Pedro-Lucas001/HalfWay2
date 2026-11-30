#!/usr/bin/env python3
"""
HalfWay2 - Suite Automatizada de Testes End-to-End (Selenium WebDriver)
Cobre: Login (invalido e valido), Filtros Avancados, CRUD de Itens (Vagas),
CRUD de Servicos, Cadastro de Empresas, Chatbot IA (PLN + Dialogo Multi-Turno),
Central IA & RPA, Responsividade e Logout.
"""

import os
import sys
import time
import unittest
from selenium import webdriver
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import Select, WebDriverWait

BASE_URL = os.environ.get("HALFWAY2_URL", "http://127.0.0.1:5173")
HEADLESS = os.environ.get("HEADLESS", "1") != "0"
SCREENSHOT_DIR = os.environ.get("SCREENSHOT_DIR", "")


class HalfWay2E2ETest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        options = Options()
        if HEADLESS:
            options.add_argument("--headless=new")
        options.add_argument("--no-sandbox")
        options.add_argument("--disable-dev-shm-usage")
        options.add_argument("--window-size=1366,900")
        options.add_argument("--disable-gpu")

        chromedriver_path = os.environ.get("CHROMEDRIVER_PATH")
        if chromedriver_path and os.path.isfile(chromedriver_path):
            cls.driver = webdriver.Chrome(service=Service(chromedriver_path), options=options)
        else:
            cls.driver = webdriver.Chrome(options=options)

        cls.wait = WebDriverWait(cls.driver, 12)
        if SCREENSHOT_DIR:
            os.makedirs(SCREENSHOT_DIR, exist_ok=True)

    @classmethod
    def tearDownClass(cls):
        if getattr(cls, "driver", None):
            cls.driver.quit()

    def save_shot(self, name):
        if SCREENSHOT_DIR:
            self.driver.save_screenshot(os.path.join(SCREENSHOT_DIR, f"{name}.png"))

    def reset_to_login_page(self):
        self.driver.get(BASE_URL)
        self.wait.until(
            lambda d: len(d.find_elements(By.ID, "login-email")) > 0
            or len(d.find_elements(By.ID, "btn-logout")) > 0
        )
        logout_btns = self.driver.find_elements(By.ID, "btn-logout")
        if logout_btns:
            logout_btns[0].click()
            self.wait.until(EC.visibility_of_element_located((By.ID, "login-email")))

    def login_as_admin(self):
        self.reset_to_login_page()
        email_input = self.wait.until(EC.visibility_of_element_located((By.ID, "login-email")))
        email_input.clear()
        email_input.send_keys("admin@halfway2.com.br")
        pwd_input = self.driver.find_element(By.ID, "login-password")
        pwd_input.clear()
        pwd_input.send_keys("HalfWay@2026")
        self.driver.find_element(By.ID, "login-submit").click()
        self.wait.until(EC.visibility_of_element_located((By.ID, "app-shell")))

    def test_01_login_invalido(self):
        """CT01 - Tentativa de login com credenciais invalidas deve exibir erro."""
        self.reset_to_login_page()

        email_input = self.wait.until(EC.visibility_of_element_located((By.ID, "login-email")))
        email_input.send_keys("invalido@halfway2.com.br")
        self.driver.find_element(By.ID, "login-password").send_keys("SenhaErrada123")
        self.driver.find_element(By.ID, "login-submit").click()

        error_box = self.wait.until(EC.visibility_of_element_located((By.ID, "auth-error")))
        self.assertIn("invalidos", error_box.text.lower())
        self.save_shot("ct01_login_invalido")

    def test_02_login_valido_e_kpis(self):
        """CT02 - Login valido autentica usuario e renderiza indicadores."""
        self.login_as_admin()
        chip = self.wait.until(EC.visibility_of_element_located((By.ID, "user-profile-chip")))
        self.assertIn("Marina Azevedo", chip.text)
        metric = self.wait.until(EC.visibility_of_element_located((By.ID, "metric-items-open")))
        self.assertTrue(len(metric.text.strip()) > 0)
        self.save_shot("ct02_feed_vagas")

    def test_03_filtros_avancados_vagas(self):
        """CT03 - Filtros anti-spam (empresa verificada + modalidade Remoto)."""
        self.login_as_admin()
        self.wait.until(EC.visibility_of_element_located((By.ID, "filter-verified-only"))).click()
        Select(self.driver.find_element(By.ID, "filter-work-model")).select_by_value("Remoto")
        time.sleep(0.6)
        cards = self.driver.find_elements(By.CSS_SELECTOR, "article[data-item-id]")
        self.assertGreater(len(cards), 0)
        for card in cards:
            self.assertIn("Remoto", card.text)
            self.assertIn("Empresa Verificada", card.text)
        self.driver.find_element(By.ID, "btn-reset-item-filters").click()
        time.sleep(0.4)

    def test_04_crud_itens_vagas(self):
        """CT04 - CRUD completo de Itens (Vagas): Criar, Ler, Editar e Excluir."""
        self.login_as_admin()
        unique_title = f"Engenheiro QA Selenium E2E {int(time.time())}"
        edited_title = f"{unique_title} Atualizado"

        # CREATE
        self.wait.until(EC.element_to_be_clickable((By.ID, "btn-new-item"))).click()
        self.wait.until(EC.visibility_of_element_located((By.ID, "item-title"))).send_keys(unique_title)
        self.driver.find_element(By.ID, "item-description").send_keys(
            "Vaga criada automaticamente pela suite Selenium WebDriver para validar CRUD completo de itens."
        )
        self.driver.find_element(By.ID, "btn-save-item").click()
        self.wait.until(EC.invisibility_of_element_located((By.ID, "item-modal")))

        # READ
        self.wait.until(
            lambda d: any(unique_title in c.text for c in d.find_elements(By.CSS_SELECTOR, "article[data-item-id]"))
        )
        target_card = next(
            c for c in self.driver.find_elements(By.CSS_SELECTOR, "article[data-item-id]")
            if unique_title in c.text
        )
        item_id = target_card.get_attribute("data-item-id")

        # UPDATE
        self.driver.find_element(By.ID, f"btn-edit-item-{item_id}").click()
        title_field = self.wait.until(EC.visibility_of_element_located((By.ID, "item-title")))
        title_field.clear()
        title_field.send_keys(edited_title)
        self.driver.find_element(By.ID, "btn-save-item").click()
        self.wait.until(EC.invisibility_of_element_located((By.ID, "item-modal")))
        self.wait.until(
            lambda d: edited_title in d.find_element(By.ID, f"item-card-{item_id}").text
        )

        # DELETE
        self.driver.find_element(By.ID, f"btn-delete-item-{item_id}").click()
        self.wait.until(EC.invisibility_of_element_located((By.ID, f"item-card-{item_id}")))

    def test_05_crud_servicos(self):
        """CT05 - CRUD completo de Servicos: Criar, Ler, Editar e Excluir."""
        self.login_as_admin()
        self.wait.until(EC.element_to_be_clickable((By.ID, "nav-servicos"))).click()
        self.wait.until(EC.visibility_of_element_located((By.ID, "servicos-heading")))

        svc_name = f"Mentoria Arquitetura Selenium {int(time.time())}"
        svc_edited = f"{svc_name} Pro"

        # CREATE
        self.driver.find_element(By.ID, "btn-new-service").click()
        self.wait.until(EC.visibility_of_element_located((By.ID, "service-name"))).send_keys(svc_name)
        price_el = self.driver.find_element(By.ID, "service-price")
        price_el.clear()
        price_el.send_keys("620")
        self.driver.find_element(By.ID, "service-description").send_keys(
            "Servico criado automaticamente pela suite de testes Selenium para validacao do CRUD."
        )
        self.driver.find_element(By.ID, "btn-save-service").click()
        self.wait.until(EC.invisibility_of_element_located((By.ID, "service-modal")))

        # READ
        self.wait.until(
            lambda d: any(svc_name in c.text for c in d.find_elements(By.CSS_SELECTOR, "article[data-service-id]"))
        )
        target_card = next(
            c for c in self.driver.find_elements(By.CSS_SELECTOR, "article[data-service-id]")
            if svc_name in c.text
        )
        svc_id = target_card.get_attribute("data-service-id")
        self.save_shot("ct05_servicos")

        # UPDATE
        self.driver.find_element(By.ID, f"btn-edit-service-{svc_id}").click()
        name_field = self.wait.until(EC.visibility_of_element_located((By.ID, "service-name")))
        name_field.clear()
        name_field.send_keys(svc_edited)
        self.driver.find_element(By.ID, "btn-save-service").click()
        self.wait.until(EC.invisibility_of_element_located((By.ID, "service-modal")))
        self.wait.until(
            lambda d: svc_edited in d.find_element(By.ID, f"service-card-{svc_id}").text
        )

        # DELETE
        self.driver.find_element(By.ID, f"btn-delete-service-{svc_id}").click()
        self.wait.until(EC.invisibility_of_element_located((By.ID, f"service-card-{svc_id}")))

    def test_06_crud_empresas(self):
        """CT06 - Cadastro, listagem e exclusao de Empresa na rede HalfWay2."""
        self.login_as_admin()
        self.wait.until(EC.element_to_be_clickable((By.ID, "nav-empresas"))).click()
        self.wait.until(EC.visibility_of_element_located((By.ID, "empresas-heading")))

        ts = int(time.time()) % 100000
        comp_name = f"Horizonte QA Tech {ts}"
        cnpj = f"55.{ts:05d}/0001-90"

        self.driver.find_element(By.ID, "btn-new-company").click()
        self.wait.until(EC.visibility_of_element_located((By.ID, "company-name"))).send_keys(comp_name)
        self.driver.find_element(By.ID, "company-cnpj").send_keys(cnpj)
        self.driver.find_element(By.ID, "company-description").send_keys(
            "Empresa cadastrada pelo teste automatizado Selenium para divulgacao transparente de vagas."
        )
        self.driver.find_element(By.ID, "btn-save-company").click()
        self.wait.until(EC.invisibility_of_element_located((By.ID, "company-modal")))

        self.wait.until(lambda d: comp_name in d.page_source)
        card = next(
            c for c in self.driver.find_elements(By.CSS_SELECTOR, "article[id^='company-card-']")
            if comp_name in c.text
        )
        comp_id = card.get_attribute("id").replace("company-card-", "")
        self.driver.find_element(By.ID, f"btn-delete-company-{comp_id}").click()
        self.wait.until(EC.invisibility_of_element_located((By.ID, f"company-card-{comp_id}")))

    def test_07_chatbot_pln_e_dialogo_multiturno(self):
        """CT07 & CT08 - Chatbot IA: consulta PLN + dialogo multi-turno criando vaga real."""
        self.login_as_admin()
        self.wait.until(EC.element_to_be_clickable((By.ID, "chatbot-toggle"))).click()
        self.wait.until(EC.visibility_of_element_located((By.ID, "chatbot-drawer")))

        def send_chat(text):
            inp = self.wait.until(EC.element_to_be_clickable((By.ID, "chatbot-input")))
            inp.clear()
            inp.send_keys(text)
            self.driver.find_element(By.ID, "chatbot-send").click()
            time.sleep(0.8)

        # Consulta PLN
        send_chat("Listar vagas remotas")
        messages_box = self.driver.find_element(By.ID, "chatbot-messages")
        self.assertIn("PLN: list_items", messages_box.text)

        # Fluxo multi-turno (Gerenciamento de Dialogo -> Execucao no Back-End)
        bot_job_title = f"Arquiteto Chatbot IA {int(time.time())}"
        send_chat("criar vaga")
        self.assertIn("titulo da vaga", messages_box.text.lower())
        send_chat(bot_job_title)
        self.assertIn("modalidade", messages_box.text.lower())
        send_chat("Remoto")
        self.assertIn("salario minimo", messages_box.text.lower())
        send_chat("11500")

        self.wait.until(lambda d: bot_job_title in d.find_element(By.ID, "chatbot-messages").text)
        self.assertIn("publicada com sucesso", messages_box.text.lower())
        self.save_shot("ct07_chatbot_ia")

        # Limpa a vaga criada via chat para manter a base higienizada
        self.driver.find_element(By.ID, "chatbot-close").click()
        self.wait.until(
            lambda d: any(bot_job_title in c.text for c in d.find_elements(By.CSS_SELECTOR, "article[data-item-id]"))
        )
        card = next(
            c for c in self.driver.find_elements(By.CSS_SELECTOR, "article[data-item-id]")
            if bot_job_title in c.text
        )
        item_id = card.get_attribute("data-item-id")
        self.driver.find_element(By.ID, f"btn-delete-item-{item_id}").click()
        self.wait.until(EC.invisibility_of_element_located((By.ID, f"item-card-{item_id}")))

    def test_08_central_ia_rpa_e_auditoria(self):
        """CT09 - Central IA & RPA: execucao de workflow RPA e validacao das tabelas de auditoria."""
        self.login_as_admin()
        self.wait.until(EC.element_to_be_clickable((By.ID, "nav-ia"))).click()
        self.wait.until(EC.visibility_of_element_located((By.ID, "ia-heading")))

        rpa_btn = self.wait.until(EC.element_to_be_clickable((By.ID, "btn-rpa-audit_jobs")))
        rpa_btn.click()
        time.sleep(0.8)

        rpa_table = self.driver.find_element(By.ID, "rpa-jobs-table")
        self.assertIn("Auditoria Cognitiva Anti-Spam de Vagas", rpa_table.text)
        audit_table = self.driver.find_element(By.ID, "chat-audit-table")
        self.assertIn("list_items", audit_table.text)
        self.save_shot("ct09_central_ia_rpa")

    def test_09_responsividade_mobile_e_logout(self):
        """CT10 - Renderizacao responsiva mobile (390x844) e logout seguro."""
        self.login_as_admin()
        self.driver.set_window_size(390, 844)
        time.sleep(0.4)

        self.wait.until(EC.element_to_be_clickable((By.ID, "chatbot-toggle"))).click()
        drawer = self.wait.until(EC.visibility_of_element_located((By.ID, "chatbot-drawer")))
        rect = drawer.rect
        self.assertGreaterEqual(rect["width"], 360)
        self.driver.find_element(By.ID, "chatbot-close").click()

        self.driver.set_window_size(1366, 900)
        self.wait.until(EC.element_to_be_clickable((By.ID, "btn-logout"))).click()
        self.wait.until(EC.visibility_of_element_located((By.ID, "auth-page")))


if __name__ == "__main__":
    runner = unittest.TextTestRunner(verbosity=2)
    suite = unittest.defaultTestLoader.loadTestsFromTestCase(HalfWay2E2ETest)
    result = runner.run(suite)
    sys.exit(0 if result.wasSuccessful() else 1)
