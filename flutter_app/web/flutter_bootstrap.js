{{flutter_js}}
{{flutter_build_config}}

const gameRenderer = { canvasKitBaseUrl: new URL('canvaskit/', document.baseURI).href };
_flutter.loader.load({
  config: gameRenderer,
  serviceWorkerSettings: { serviceWorkerVersion: {{flutter_service_worker_version}} },
  onEntrypointLoaded: async (initializer) => {
    try {
      const engine = await initializer.initializeEngine(gameRenderer);
      await engine.runApp();
    } catch (error) {
      window.showLaunchRetry();
      throw error;
    }
  }
}).catch(() => window.showLaunchRetry());
