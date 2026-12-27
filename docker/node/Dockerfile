FROM node:26-alpine

RUN mkdir -p /app/node_modules && chown -R node:node /app

USER node
WORKDIR /app

# 起動のたびに、package-lock.json のとおりに部品をそろえてから開発サーバーを動かす
CMD ["sh", "-c", "npm ci && npm run dev -- --host 0.0.0.0 --port 5173 --strictPort"]
