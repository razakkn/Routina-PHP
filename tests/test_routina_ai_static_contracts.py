from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
AI = ROOT / "routina_ai"


def read(rel: str) -> str:
    return (AI / rel).read_text(encoding="utf-8")


def test_home_assistant_adapter_contract_exists():
    client = read("src/Integrations/HomeAssistant/HomeAssistantClient.php")
    assert "final class HomeAssistantClient" in client
    assert "function states" in client
    assert "function callService" in client
    assert "HOME_ASSISTANT_URL" in client
    assert "HOME_ASSISTANT_TOKEN" in client


def test_device_service_exposes_safe_home_assistant_actions():
    service = read("src/Domain/Devices/DeviceService.php")
    assert "final class DeviceService" in service
    assert "function entities" in service
    assert "function states" in service
    assert "function callService" in service
    assert "function announce" in service
    assert "isServiceAllowed" in service
    assert "ROUTINA_DEVICE_ALLOWED_SERVICES" in service


def test_reporting_service_contract_exists():
    service = read("src/Domain/Reports/ReportingService.php")
    assert "final class ReportingService" in service
    assert "function daily" in service
    assert "function weekly" in service
    assert "tasks" in service
    assert "open_tasks" in service


def test_routes_are_wired_for_devices_and_reports():
    index = read("public/index.php")
    expected_routes = [
        "/api/v1/devices/entities",
        "/api/v1/devices/states",
        "/api/v1/devices/services",
        "/api/v1/devices/announce",
        "/api/v1/reports/daily",
        "/api/v1/reports/weekly",
    ]
    for route in expected_routes:
        assert route in index
    assert "devices:read" in index
    assert "devices:write" in index
    assert "reports:read" in index


def test_docs_track_ha_adapter_and_reporting_module():
    modules = read("docs/MODULES.md")
    pending = read("docs/PENDING.md")
    env = read(".env.example")
    assert "Devices" in modules and "Home Assistant" in modules
    assert "Reporting" in modules
    assert "HOME_ASSISTANT_URL" in env
    assert "ROUTINA_DEVICE_ALLOWED_SERVICES" in env
    assert "Reports: daily and weekly" in pending
